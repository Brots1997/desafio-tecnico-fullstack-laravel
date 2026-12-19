<?php

namespace App\Jobs;

use App\Enums\AttemptStatus;
use App\Enums\RequestStatus;
use App\Models\ProcessingAttempt;
use App\Models\ReimbursementRequest;
use App\Services\Contracts\ExpenseAnalyzerInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Análise assíncrona da solicitação (RF03/RF04/RF07). Roda no worker.
 *
 * Fluxo: pending -> processing -> processed. Se der erro técnico a execução
 * volta para pending (para a próxima tentativa) e, esgotadas as tentativas, vira failed.
 */
class ProcessReimbursementJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /** Tentativas automáticas antes de marcar como falha (RF07). */
    public int $tries = 3;

    /** Segundos de espera entre as tentativas. */
    public array $backoff = [10, 60];

    public int $timeout = 120;

    public function __construct(public int $reimbursementId)
    {
    }

    public function handle(ExpenseAnalyzerInterface $analyzer): void
    {
        $attempt = $this->start();
        if ($attempt === null) {
            return;
        }

        try {
            DB::transaction(function () use ($analyzer, $attempt) {
                $request = ReimbursementRequest::query()->lockForUpdate()->findOrFail($this->reimbursementId);
                $expenses = $request->expenses()->get();

                $result = $analyzer->analyze($expenses, now());

                foreach ($expenses as $expense) {
                    $expense->status = $result['expenses'][$expense->id]['status'];
                    $expense->rejection_reasons = $result['expenses'][$expense->id]['reasons'] ?: null;
                    $expense->save();
                }

                foreach ($result['totals'] as $column => $value) {
                    $request->{$column} = $value;
                }
                $request->status = RequestStatus::PROCESSED;
                $request->processed_at = now();
                $request->save();

                $attempt->status = AttemptStatus::Succeeded;
                $attempt->finished_at = now();
                $attempt->save();
            });
        } catch (Throwable $e) {
            $this->registerFailure($attempt->id, $e);
            Log::error('Falha ao processar solicitação de reembolso', [
                'reimbursement_id' => $this->reimbursementId,
                'attempt' => $attempt->attempt,
                'exception' => $e,
            ]);

            throw $e;
        }
    }

    public function failed(Throwable $e): void
    {
        DB::transaction(function () use ($e) {
            $request = ReimbursementRequest::query()->lockForUpdate()->find($this->reimbursementId);
            if ($request === null || $request->status === RequestStatus::PROCESSED) {
                return;
            }

            $request->status = RequestStatus::FAILED;
            $request->save();

            // Garante que a última tentativa não fique como "em execução".
            ProcessingAttempt::query()
                ->where('reimbursement_request_id', $this->reimbursementId)
                ->where('status', AttemptStatus::Started->value)
                ->update([
                    'status' => AttemptStatus::Failed->value,
                    'error_message' => $e->getMessage(),
                    'finished_at' => now(),
                ]);
        });

        Log::error('Solicitação de reembolso marcada como falha após esgotar as tentativas', [
            'reimbursement_id' => $this->reimbursementId,
            'exception' => $e,
        ]);
    }

    /**
     * Reserva a execução: só passa se a solicitação estiver "pending".
     * O lockForUpdate impede que dois workers peguem a mesma solicitação.
     */
    private function start(): ?ProcessingAttempt
    {
        return DB::transaction(function () {
            $request = ReimbursementRequest::query()->lockForUpdate()->find($this->reimbursementId);

            if ($request === null || $request->status !== RequestStatus::PENDING) {
                return null;
            }

            $request->status = RequestStatus::PROCESSING;
            $request->save();

            return ProcessingAttempt::create([
                'reimbursement_request_id' => $request->id,
                'attempt' => ((int) ProcessingAttempt::where('reimbursement_request_id', $request->id)->max('attempt')) + 1,
                'status' => AttemptStatus::Started,
                'started_at' => now(),
            ]);
        });
    }

    private function registerFailure(int $attemptId, Throwable $e): void
    {
        DB::transaction(function () use ($attemptId, $e) {
            ProcessingAttempt::whereKey($attemptId)->update([
                'status' => AttemptStatus::Failed->value,
                'error_message' => mb_substr($e->getMessage(), 0, 1000),
                'finished_at' => now(),
            ]);

            // Volta para "pending": a próxima tentativa do Job só começa se estiver assim.
            ReimbursementRequest::whereKey($this->reimbursementId)
                ->where('status', RequestStatus::PROCESSING->value)
                ->update(['status' => RequestStatus::PENDING->value]);
        });
    }
}

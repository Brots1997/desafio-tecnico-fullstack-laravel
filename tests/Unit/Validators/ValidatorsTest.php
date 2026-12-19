<?php

namespace Tests\Unit\Validators;

use App\DTOs\DepartmentDTO;
use App\DTOs\ExpenseDTO;
use App\DTOs\ReimbursementDTO;
use App\DTOs\UserDTO;
use App\Enums\Enums\CrudRules;
use App\Models\Department;
use App\Models\User;
use App\Validators\DepartmentValidator;
use App\Validators\ExpenseValidator;
use App\Validators\ReimbursementValidator;
use App\Validators\UserValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ValidatorsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // a listagem de despesas exige uma solicitação existente
        \App\Models\ReimbursementRequest::create(['user_id' => User::factory()->create()->id]);
    }

    private function errors(callable $validate): array
    {
        try {
            $validate();
        } catch (ValidationException $e) {
            return array_keys($e->errors());
        }

        return [];
    }

    // ------------------------------------------------------------ perPage / período (GET)

    public static function validatorsDeListagem(): array
    {
        return [
            'usuário' => [fn (array $f) => (new UserValidator)->validate(CrudRules::GET, UserDTO::fromArray($f))],
            'departamento' => [fn (array $f) => (new DepartmentValidator)->validate(CrudRules::GET, DepartmentDTO::fromArray($f))],
            'despesa' => [fn (array $f) => (new ExpenseValidator)->validate(CrudRules::GET, ExpenseDTO::fromArray($f + ['reimbursement_request_id' => \App\Models\ReimbursementRequest::value('id')]))],
            'solicitação' => [fn (array $f) => (new ReimbursementValidator)->validate(CrudRules::GET, ReimbursementDTO::fromArray($f))],
        ];
    }

    #[DataProvider('validatorsDeListagem')]
    public function test_get_valida_perpage(callable $validate): void
    {
        foreach (['abc', '0', '-1', '101', '2.5', ['1']] as $invalid) {
            $this->assertSame(['perPage'], $this->errors(fn () => $validate(['perPage' => $invalid])), json_encode($invalid));
        }
        foreach ([1, '1', 50, '100'] as $valid) {
            $this->assertSame([], $this->errors(fn () => $validate(['perPage' => $valid])), json_encode($valid));
        }
    }

    #[DataProvider('validatorsDeListagem')]
    public function test_get_valida_periodos(callable $validate): void
    {
        foreach (['created_at', 'updated_at'] as $field) {
            $this->assertSame([$field], $this->errors(fn () => $validate([$field => 'ontem'])));
            $this->assertSame([$field], $this->errors(fn () => $validate([$field => ['2026-12-01']])));
            $this->assertContains("{$field}.0", $this->errors(fn () => $validate([$field => ['x', '2026-12-01']])));
            $this->assertSame([], $this->errors(fn () => $validate([$field => ['2026-12-01', '2026-12-31']])));
        }
    }

    #[DataProvider('validatorsDeListagem')]
    public function test_get_aceita_filtro_vazio(callable $validate): void
    {
        $this->assertSame([], $this->errors(fn () => $validate([])));
    }

    // ------------------------------------------------------------ solicitação

    public function test_solicitacao_get_valida_status_e_conclusao(): void
    {
        $v = new ReimbursementValidator;
        $get = fn (array $f) => $this->errors(fn () => $v->validate(CrudRules::GET, ReimbursementDTO::fromArray($f)));

        $this->assertSame(['status'], $get(['status' => 'qualquer']));
        foreach (['draft', 'pending', 'processing', 'processed', 'failed'] as $status) {
            $this->assertSame([], $get(['status' => $status]));
        }
        $this->assertSame(['processed_at'], $get(['processed_at' => 'hoje']));
        $this->assertSame([], $get(['processed_at' => ['2026-12-01', '2026-12-02']]));
    }

    public function test_solicitacao_post_exige_apenas_o_dono_para_permitir_rascunho(): void
    {
        $user = User::factory()->create();
        $v = new ReimbursementValidator;
        $post = fn (array $f) => $this->errors(fn () => $v->validate(CrudRules::POST, ReimbursementDTO::fromArray($f)));

        $this->assertSame(['user_id'], $post([]));
        $this->assertSame([], $post(['user_id' => $user->id]));
        $this->assertSame(['department_id'], $post(['user_id' => $user->id, 'department_id' => 9999]));
    }

    // ------------------------------------------------------------ despesa

    public function test_despesa_get_exige_a_solicitacao_e_put_nao_move_a_despesa(): void
    {
        $id = \App\Models\ReimbursementRequest::value('id');
        $v = new ExpenseValidator;
        $run = fn (CrudRules $rule, array $f) => $this->errors(fn () => $v->validate($rule, ExpenseDTO::fromArray($f)));

        $this->assertSame(['reimbursement_request_id'], $run(CrudRules::GET, []));
        $this->assertSame(['reimbursement_request_id'], $run(CrudRules::GET, ['reimbursement_request_id' => 'abc']));
        $this->assertSame([], $run(CrudRules::GET, ['reimbursement_request_id' => $id]));
        $this->assertSame(['reimbursement_request_id'], $run(CrudRules::PUT, ['reimbursement_request_id' => $id]));
        $this->assertSame([], $run(CrudRules::PUT, ['category' => 'Nova']));
    }

    public function test_solicitacao_put_proibe_dono_situacao_e_resultado(): void
    {
        $v = new ReimbursementValidator;
        $put = fn (array $f) => $this->errors(fn () => $v->validate(CrudRules::PUT, ReimbursementDTO::fromArray($f)));

        $this->assertSame([], $put(['justification' => 'ok']));
        foreach (['user_id' => 1, 'status' => 'processed', 'total_requested' => '1.00', 'total_approved' => '1.00',
            'total_rejected' => '1.00', 'approved_count' => 1, 'rejected_count' => 1, 'processed_at' => '2026-12-01'] as $field => $value) {
            $this->assertSame([$field], $put([$field => $value]), $field);
        }
    }

    public function test_despesa_post_exige_campos_e_valor_valido(): void
    {
        $request = \App\Models\ReimbursementRequest::create(['user_id' => User::factory()->create()->id]);
        $v = new ExpenseValidator;
        $post = fn (array $f) => $this->errors(fn () => $v->validate(CrudRules::POST, ExpenseDTO::fromArray($f)));
        $base = [
            'reimbursement_request_id' => $request->id, 'category' => 'A', 'description' => 'B',
            'expense_date' => '2026-12-01', 'amount' => '10.00', 'receipt_number' => 'N1',
        ];

        $this->assertSame([], $post($base));
        $this->assertEqualsCanonicalizing(
            ['reimbursement_request_id', 'category', 'description', 'expense_date', 'amount', 'receipt_number'],
            $post([])
        );
        foreach (['0', '-1', '1.999', 'abc'] as $amount) {
            $this->assertSame(['amount'], $post(['amount' => $amount] + $base), $amount);
        }
        $this->assertSame(['expense_date'], $post(['expense_date' => 'amanhã'] + $base));
    }

    public function test_despesa_nao_aplica_regras_de_reprovacao_no_cadastro(): void
    {
        $request = \App\Models\ReimbursementRequest::create(['user_id' => User::factory()->create()->id]);
        $v = new ExpenseValidator;

        $errors = $this->errors(fn () => $v->validate(CrudRules::POST, ExpenseDTO::fromArray([
            'reimbursement_request_id' => $request->id, 'category' => 'A', 'description' => 'B',
            'expense_date' => now()->addYear()->toDateString(), // data futura
            'amount' => '99999.00',                              // acima de R$ 500
            'receipt_number' => 'REPETIDO',
        ])));

        $this->assertSame([], $errors);
    }

    // ------------------------------------------------------------ usuário

    public function test_usuario_post_exige_senha_e_cpf_valido(): void
    {
        $v = new UserValidator;
        $post = fn (array $f) => $this->errors(fn () => $v->validate(CrudRules::POST, UserDTO::fromArray($f)));
        $base = ['name' => 'Ana', 'email' => 'ana@x.com', 'cpf' => '529.982.247-25', 'password' => 'senha-forte-123'];

        $this->assertSame([], $post($base), 'CPF com máscara é aceito');
        $this->assertEqualsCanonicalizing(['name', 'email', 'cpf', 'password'], $post([]));
        $this->assertSame(['password'], $post(['password' => 'curta'] + $base));
        $this->assertSame(['cpf'], $post(['cpf' => '111.111.111-11'] + $base));
        $this->assertSame(['email'], $post(['email' => 'não-é-email'] + $base));
    }

    public function test_usuario_exige_email_e_cpf_unicos_e_ignora_o_proprio_no_put(): void
    {
        $existing = User::factory()->create(['email' => 'dup@x.com', 'cpf' => '52998224725']);
        $v = new UserValidator;
        $base = ['name' => 'Ana', 'email' => 'novo@x.com', 'cpf' => '11144477735', 'password' => 'senha-forte-123'];

        $this->assertEqualsCanonicalizing(['email'], $this->errors(fn () => $v->validate(CrudRules::POST, UserDTO::fromArray(['email' => 'dup@x.com'] + $base))));
        $this->assertSame(['cpf'], $this->errors(fn () => $v->validate(CrudRules::POST, UserDTO::fromArray(['cpf' => '529.982.247-25'] + $base))));

        // PUT do próprio usuário com os mesmos e-mail/CPF é permitido
        $this->assertSame([], $this->errors(fn () => $v->ignoring($existing->id)->validate(
            CrudRules::PUT, UserDTO::fromArray(['email' => 'dup@x.com', 'cpf' => '52998224725'])
        )));
        // mas não com os de outro usuário
        $other = User::factory()->create(['email' => 'outro@x.com', 'cpf' => '11144477735']);
        $this->assertEqualsCanonicalizing(['email', 'cpf'], $this->errors(fn () => $v->ignoring($other->id)->validate(
            CrudRules::PUT, UserDTO::fromArray(['email' => 'dup@x.com', 'cpf' => '52998224725'])
        )));
    }

    // ------------------------------------------------------------ departamento

    public function test_departamento_exige_nome_unico(): void
    {
        $dept = Department::create(['name' => 'TI']);
        $v = new DepartmentValidator;

        $this->assertSame(['name'], $this->errors(fn () => $v->validate(CrudRules::POST, DepartmentDTO::fromArray([]))));
        $this->assertSame(['name'], $this->errors(fn () => $v->validate(CrudRules::POST, DepartmentDTO::fromArray(['name' => 'TI']))));
        $this->assertSame([], $this->errors(fn () => $v->validate(CrudRules::POST, DepartmentDTO::fromArray(['name' => 'RH']))));
        $this->assertSame([], $this->errors(fn () => $v->ignoring($dept->id)->validate(CrudRules::PUT, DepartmentDTO::fromArray(['name' => 'TI']))));
    }
}

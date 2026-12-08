<?php
// Helpers shared by the tests of this project.
declare(strict_types=1);

use App\Core\{App, Database, Migrator, Request, Response, Session};
use App\Models\{Target, User};
use App\Repositories\UserRepository;
use App\Services\TargetFiles;

/** A clean database and session for one test. */
function fresh(): void
{
    Database::reset();
    Database::boot();
    Migrator::run();
    if (!Database::isSqlite()) { // a real server keeps its data between tests
        $pdo = Database::pdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach (['targets', 'users', 'rate_limits', 'target_stats'] as $table) {
            $pdo->exec("TRUNCATE TABLE `$table`");
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    }
    $_SESSION = [];
    setEnv('TRUSTED_PROXY', 'false');
}

/** env() reads $_ENV (filled from .env) before getenv(), so a test must set both. */
function setEnv(string $key, string $value): void
{
    putenv("$key=$value");
    $_ENV[$key] = $value;
}

function request(string $method, string $path, array $post = [], array $server = [], array $files = []): Request
{
    return new Request($method, $path, [], $post, $files, $server + ['REMOTE_ADDR' => '203.0.113.7', 'HTTP_USER_AGENT' => 'TestPhone/1'], []);
}

function send(Request $r): Response
{
    return App::handle(require base_path('app/routes.php'), $r);
}

/** A TAM account with a fresh TAM session (no renewal is due, so no call to TAM is made). */
function makeUser(string $tamUid = 'cust-owner', string $plan = 'user'): User
{
    $users = new UserRepository();
    $user = $users->createFromTam($tamUid, 'Owner', $plan);
    $users->saveTamSession((int) $user->id, 'test-refresh');
    return $users->find((int) $user->id) ?? throw new RuntimeException('test user missing');
}

function signIn(User $u): void
{
    $_SESSION['user_id'] = (int) $u->id;
}

function makeTarget(User $u, array $extra = []): Target
{
    return Target::query()->create($extra + [
        'user_id' => $u->id, 'slug' => 'abcde23456', 'name' => 'Menu', 'greeting' => 'Welcome', 'model' => 'burger',
        'action_type' => 'whatsapp', 'action_data' => json_encode(['phone' => '491510000000', 'text' => 'I want to order & pay']), 'image_path' => 'uploads/a.webp', 'mind_path' => 'uploads/a.mind',
        'created_at' => date('Y-m-d H:i:s'),
    ]);
}

/** Files that are never written: records what the service asked for. */
final class FakeFiles extends TargetFiles
{
    /** @var list<string> */
    public array $deleted = [];

    public function image(array $file): string
    {
        return 'uploads/new.webp';
    }

    public function mind(array $file): string
    {
        return 'uploads/new.mind';
    }

    public function model(array $file): string
    {
        return 'uploads/new.glb';
    }

    public function delete(?string $rel): void
    {
        $this->deleted[] = (string) $rel;
    }
}

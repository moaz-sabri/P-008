<?php
declare(strict_types=1);

require_once __DIR__ . '/support.php';

use App\Core\Session;
use App\Models\Target;
use App\Repositories\TargetRepository;
use App\Services\{TargetFiles, TargetService, ValidationException};
use App\Support\WhatsApp;

$input = ['name' => 'My menu', 'greeting' => 'Welcome', 'model' => 'burger', 'phone' => '+49 (151) 000-0000', 'order_text' => '', 'order_enabled' => '1'];
$files = ['image' => ['name' => 'a.png'], 'mind' => ['name' => 'a.mind']];

return [
    'a target is created with a slug, a clean phone and a default message' => function () use ($input, $files): void {
        fresh();
        $user = makeUser();
        $target = (new TargetService(new TargetRepository(), new FakeFiles()))->create((int) $user->id, $input, $files);
        assert_same(10, strlen($target->slug));
        assert_same('491510000000', $target->phone);
        assert_same(t('scan.orderText'), $target->order_text);
        assert_same('uploads/new.mind', $target->mind_path);
    },

    'invalid input is reported per field' => function () use ($input, $files): void {
        fresh();
        $service = new TargetService(new TargetRepository(), new FakeFiles());
        $user = makeUser();
        foreach ([['name', ''], ['greeting', str_repeat('x', 31)], ['model', 'dragon'], ['phone', '12345']] as [$field, $value]) {
            try {
                $service->create((int) $user->id, [$field => $value] + $input, $files);
                throw new RuntimeException("$field should be refused");
            } catch (ValidationException $e) {
                assert_true(isset($e->errors[$field]), $field);
            }
        }
        assert_same(0, Target::query()->count());
    },

    'one account has at most five targets' => function () use ($input, $files): void {
        fresh();
        $service = new TargetService(new TargetRepository(), new FakeFiles());
        $user = makeUser();
        for ($i = 0; $i < 5; $i++) {
            $service->create((int) $user->id, $input, $files);
        }
        assert_true(!$service->canCreate((int) $user->id));
        assert_throws(fn () => $service->create((int) $user->id, $input, $files), ValidationException::class);
        assert_same(5, count($service->list((int) $user->id)));
    },

    'an account only sees, changes and deletes its own targets' => function () use ($input, $files): void {
        fresh();
        $files_ = new FakeFiles();
        $service = new TargetService(new TargetRepository(), $files_);
        $a = makeUser('a@example.com');
        $b = makeUser('b@example.com');
        $mine = $service->create((int) $a->id, $input, $files);
        assert_true($service->find((int) $mine->id, (int) $b->id) === null);
        assert_true($service->update((int) $mine->id, (int) $b->id, ['name' => 'Hacked'] + $input) === null);
        assert_true(!$service->delete((int) $mine->id, (int) $b->id));
        assert_same('My menu', $service->find((int) $mine->id, (int) $a->id)->name);

        $changed = $service->update((int) $mine->id, (int) $a->id, ['name' => 'New name'] + $input);
        assert_same('New name', $changed->name);
        assert_true($service->delete((int) $mine->id, (int) $a->id));
        assert_same(['uploads/new.webp', 'uploads/new.mind', ''], $files_->deleted);
        assert_same(0, Target::query()->count());
    },

    'the dashboard shows only my targets, and forms need the csrf token' => function (): void {
        fresh();
        $a = makeUser('a@example.com');
        $b = makeUser('b@example.com');
        makeTarget($a, ['name' => 'Alpha target']);
        $theirs = makeTarget($b, ['name' => 'Beta target', 'slug' => 'zzzzz22222']);
        signIn($a);
        $page = send(request('GET', '/targets'));
        assert_true(str_contains($page->body, 'Alpha target'));
        assert_true(!str_contains($page->body, 'Beta target'));
        assert_same(404, send(request('GET', '/targets/' . $theirs->id . '/edit'))->status);
        assert_same(403, send(request('POST', '/targets/' . $theirs->id . '/delete'))->status, 'no csrf');
        assert_same(404, send(request('POST', '/targets/' . $theirs->id . '/delete', ['_csrf' => Session::csrf()]))->status);
        assert_same(1, Target::query()->where('slug', 'zzzzz22222')->count());
    },

    'whatsapp numbers' => function (): void {
        assert_same('49151000000', WhatsApp::normalize('+49 151 0000 00'));
        assert_same('49151000000', WhatsApp::normalize('0049-151-0000-00'));
        assert_true(WhatsApp::normalize('1234567') === null);
        assert_true(WhatsApp::normalize('1234567890123456') === null);
        assert_same('https://wa.me/491510?text=a%20%26%20b', WhatsApp::url('+49 151 0', 'a & b'));
    },
    'the owner may use a model file, drop the text and hide the order button' => function () use ($input, $files): void {
        fresh();
        $fake = new FakeFiles();
        $service = new TargetService(new TargetRepository(), $fake);
        $user = makeUser();
        // "file" needs the upload; without the phone nothing is wrong when the button is off.
        $t = $service->create((int) $user->id, ['model' => 'file', 'greeting' => '', 'order_enabled' => '', 'phone' => ''] + $input, $files + ['model_file' => ['name' => 'a.glb']]);
        assert_same('uploads/new.glb', $t->model_path);
        assert_same('', $t->greeting);
        assert_same(0, (int) $t->order_enabled);
        // Switching back to a drawn model forgets (and deletes) the file.
        $back = $service->update((int) $t->id, (int) $user->id, ['model' => 'burger'] + $input);
        assert_true($back->model_path === null);
        assert_same(['uploads/new.glb'], $fake->deleted);
        // A phone is still required while the button is on.
        assert_throws(fn () => $service->update((int) $t->id, (int) $user->id, ['phone' => ''] + $input), ValidationException::class);
        // With the button off the page has no order link, and the order route is gone.
        $service->update((int) $t->id, (int) $user->id, ['order_enabled' => '', 'phone' => ''] + $input);
        $page = send(request('GET', '/s/' . $t->slug));
        assert_true(str_contains($page->body, 'data-order=""'));
        assert_same(404, send(request('GET', '/s/' . $t->slug . '/order'))->status);
    },

    'only a real binary glTF is accepted as a model' => function (): void {
        $path = tempnam(sys_get_temp_dir(), 'glb');
        $body = str_repeat('x', 8);
        file_put_contents($path, 'glTF' . pack('VV', 2, 20) . $body);
        assert_true(TargetFiles::isGlb($path, 20));
        assert_true(!TargetFiles::isGlb($path, 21), 'declared length must match');
        file_put_contents($path, 'glTF' . pack('VV', 1, 20) . $body);
        assert_true(!TargetFiles::isGlb($path, 20), 'version 2 only');
        file_put_contents($path, '<?php ' . str_repeat('x', 14));
        assert_true(!TargetFiles::isGlb($path, 20));
        unlink($path);
        assert_true(!TargetFiles::isGlb('/nonexistent/file', 20));
    },
];

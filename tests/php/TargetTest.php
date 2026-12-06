<?php
declare(strict_types=1);

require_once __DIR__ . '/support.php';

use App\Core\Session;
use App\Models\Target;
use App\Repositories\TargetRepository;
use App\Services\{TargetFiles, TargetService, ValidationException};
use App\Support\WhatsApp;

$input = ['name' => 'My menu', 'greeting' => 'Welcome', 'model' => 'burger', 'action_type' => 'whatsapp', 'a_whatsapp_phone' => '+49 (151) 000-0000', 'a_whatsapp_text' => ''];
$files = ['image' => ['name' => 'a.png'], 'mind' => ['name' => 'a.mind']];

return [
    'a target is created with a slug, a clean phone and a default message' => function () use ($input, $files): void {
        fresh();
        $user = makeUser();
        $target = (new TargetService(new TargetRepository(), new FakeFiles()))->create((int) $user->id, $input, $files);
        assert_same(10, strlen($target->slug));
        assert_same('491510000000', $target->action()['data']['phone']);
        assert_same('', $target->action()['data']['text']); // empty = the default message, chosen when it is sent
        assert_same('uploads/new.mind', $target->mind_path);
    },

    'invalid input is reported per field' => function () use ($input, $files): void {
        fresh();
        $service = new TargetService(new TargetRepository(), new FakeFiles());
        $user = makeUser();
        foreach ([['name', ''], ['greeting', str_repeat('x', 31)], ['model', 'dragon'], ['a_whatsapp_phone', '12345'], ['action_type', 'teleport']] as [$field, $value]) {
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
    'the owner may use a model file, drop the text and have no button' => function () use ($input, $files): void {
        fresh();
        $fake = new FakeFiles();
        $service = new TargetService(new TargetRepository(), $fake);
        $user = makeUser();
        $t = $service->create((int) $user->id, ['model' => 'file', 'greeting' => '', 'action_type' => 'none'] + $input, $files + ['model_file' => ['name' => 'a.glb']]);
        assert_same('uploads/new.glb', $t->model_path);
        assert_same('', $t->greeting);
        assert_true(!$t->hasAction());
        // Switching back to a drawn model forgets (and deletes) the file.
        $back = $service->update((int) $t->id, (int) $user->id, ['model' => 'burger'] + $input);
        assert_true($back->model_path === null);
        assert_same(['uploads/new.glb'], $fake->deleted);
        // While a button is chosen its required values are required.
        assert_throws(fn () => $service->update((int) $t->id, (int) $user->id, ['a_whatsapp_phone' => ''] + $input), ValidationException::class);
        // No button: no link in the page and no /go route.
        $service->update((int) $t->id, (int) $user->id, ['action_type' => 'none'] + $input);
        $page = send(request('GET', '/s/' . $t->slug));
        assert_true(str_contains($page->body, 'data-action=""'));
        assert_same(404, send(request('GET', '/s/' . $t->slug . '/go'))->status);
    },

    'every button template resolves to what the visitor opens' => function (): void {
        $d = fn (array $x) => $x;
        $cases = [
            ['whatsapp', ['phone' => '+49 151 000', 'text' => ''], 'https://wa.me/49151000?text=' . rawurlencode(t('scan.orderText'))],
            ['call', ['phone' => '00 49 151 000 00'], 'tel:+4915100000'],
            ['link', ['url' => 'example.com/menu'], 'https://example.com/menu'],
            ['review', ['place' => 'ChIJN1t_tDeuEmsRUsoyG83frY4'], 'https://search.google.com/local/writereview?placeid=ChIJN1t_tDeuEmsRUsoyG83frY4'],
            ['review', ['place' => 'https://g.page/r/abc/review'], 'https://g.page/r/abc/review'],
            ['map', ['place' => 'Alexanderplatz Berlin'], 'https://www.google.com/maps/search/?api=1&query=Alexanderplatz%20Berlin'],
            ['email', ['email' => 'a@b.co', 'subject' => 'Hi there', 'body' => ''], 'mailto:a@b.co?subject=Hi%20there'],
            ['instagram', ['username' => '@my.shop'], 'https://www.instagram.com/my.shop/'],
        ];
        foreach ($cases as [$type, $in, $expected]) {
            $fields = array_fill_keys(\App\Support\Action::TYPES[$type], '');
            $out = \App\Support\Action::resolve($type, \App\Support\Action::clean($type, $in + $fields));
            assert_same('redirect', $out['kind']);
            assert_same($expected, $out['value'], $type);
        }
        $card = \App\Support\Action::resolve('contact', \App\Support\Action::clean('contact', ['name' => 'Cafe, Berlin', 'phone' => '+49 151 000', 'email' => '', 'org' => '', 'url' => '']));
        assert_same('vcard', $card['kind']);
        assert_true(str_contains($card['value'], "FN:Cafe\\, Berlin\r\n") && str_contains($card['value'], 'TEL;TYPE=CELL:+49151000'));
    },

    'button values are validated, and only http(s) links are allowed' => function (): void {
        $bad = [
            ['link', ['url' => 'javascript:alert(1)']], ['link', ['url' => 'data:text/html,x']], ['link', ['url' => 'https://nodot']], ['link', ['url' => '']],
            ['call', ['phone' => '12']], ['email', ['email' => 'nope']], ['instagram', ['username' => 'a b/c']],
            ['review', ['place' => 'javascript:x']], ['contact', ['name' => 'Only a name']], ['whatsapp', ['phone' => '']],
        ];
        foreach ($bad as [$type, $in]) {
            $fields = array_fill_keys(\App\Support\Action::TYPES[$type], '');
            assert_throws(fn () => \App\Support\Action::clean($type, $in + $fields), ValidationException::class);
        }
    },

    'a contact button downloads a vcard, and the number is not in the page' => function () use ($input, $files): void {
        fresh();
        $user = makeUser();
        $service = new TargetService(new TargetRepository(), new FakeFiles());
        $t = $service->create((int) $user->id, ['action_type' => 'contact', 'a_contact_name' => 'Cafe Nour', 'a_contact_phone' => '+49 151 2345678'] + $input, $files);
        $page = send(request('GET', '/s/' . $t->slug));
        assert_true(!str_contains($page->body, '4915123'), 'the number stays on the server');
        assert_true(str_contains($page->body, t('action.label.contact')));
        $card = send(request('GET', '/s/' . $t->slug . '/go'));
        assert_same(200, $card->status);
        assert_true(str_contains($card->headers['Content-Type'], 'text/vcard'));
        assert_true(str_contains($card->headers['Content-Disposition'], 'attachment'));
        assert_true(str_contains($card->body, 'FN:Cafe Nour'));
    },

    'explore lists only targets the owner made public, newest first' => function () use ($input, $files): void {
        fresh();
        $user = makeUser();
        $service = new TargetService(new TargetRepository(), new FakeFiles());
        $private = $service->create((int) $user->id, ['name' => 'Secret'] + $input, $files);
        $public = $service->create((int) $user->id, ['is_public' => '1', 'public_title' => 'Corner Cafe', 'public_text' => 'Best tea'] + $input, $files);
        assert_throws(fn () => $service->create((int) $user->id, ['is_public' => '1', 'public_title' => ''] + $input, $files), ValidationException::class);
        $home = send(request('GET', '/'));
        assert_same(200, $home->status);
        assert_true(str_contains($home->body, 'Corner Cafe') && str_contains($home->body, 'Best tea'));
        assert_true(str_contains($home->body, '/s/' . $public->slug));
        assert_true(!str_contains($home->body, '/s/' . $private->slug) && !str_contains($home->body, 'Secret'));
        assert_same(200, send(request('GET', '/demo'))->status);
    },

    'the button comes from action_data and none hides it' => function (): void {
        fresh();
        $t = makeTarget(makeUser());
        $r = send(request('GET', '/s/abcde23456/go'));
        assert_same('https://wa.me/491510000000?text=I%20want%20to%20order%20%26%20pay', $r->headers['Location']);
        \App\Models\Target::query()->whereKey($t->id)->update(['action_type' => 'none']);
        assert_same(404, send(request('GET', '/s/abcde23456/go'))->status);
    },

    'a new image replaces the old image and recognition file, the link stays' => function () use ($input): void {
        fresh();
        $fake = new FakeFiles();
        $service = new TargetService(new TargetRepository(), $fake);
        $user = makeUser();
        $t = makeTarget($user);
        $same = $service->update((int) $t->id, (int) $user->id, $input); // no new image: nothing is touched
        assert_same('uploads/a.webp', $same->image_path);
        assert_same([], $fake->deleted);
        $new = $service->update((int) $t->id, (int) $user->id, $input, ['image' => ['name' => 'b.png', 'error' => UPLOAD_ERR_OK], 'mind' => ['name' => 'b.mind', 'error' => UPLOAD_ERR_OK]]);
        assert_same('uploads/new.webp', $new->image_path);
        assert_same('uploads/new.mind', $new->mind_path);
        assert_same($t->slug, $new->slug);
        assert_same(['uploads/a.webp', 'uploads/a.mind'], $fake->deleted);
    },

    'uploads:clean removes only old files no target uses' => function (): void {
        fresh();
        $dir = sys_get_temp_dir() . '/up' . bin2hex(random_bytes(3));
        mkdir($dir);
        foreach (['a.webp', 'a.mind', 'old.webp', 'young.webp', '.gitkeep'] as $f) {
            file_put_contents("$dir/$f", 'x');
        }
        touch("$dir/a.webp", time() - 7200); touch("$dir/a.mind", time() - 7200); touch("$dir/old.webp", time() - 7200); touch("$dir/.gitkeep", time() - 7200);
        makeTarget(makeUser());
        assert_same(['uploads/old.webp'], \App\Support\UploadCleaner::run($dir, true));
        assert_true(is_file("$dir/old.webp"), 'dry run keeps it');
        assert_same(['uploads/old.webp'], \App\Support\UploadCleaner::run($dir, false));
        assert_true(!is_file("$dir/old.webp") && is_file("$dir/a.webp") && is_file("$dir/young.webp") && is_file("$dir/.gitkeep"));
        foreach (scandir($dir) as $f) { is_file("$dir/$f") && unlink("$dir/$f"); } rmdir($dir);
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

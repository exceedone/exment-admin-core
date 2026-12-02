<?php

use ExmentAdminCore\Admin\Actions\DeleteRequestError;

/**
 * A delete confirmed in a dialog (swal with a turning loader) whose ajax call failed left the dialog
 * turning for good. The call now has an error handler (DeleteRequestError::script()): an answer of a
 * firewall in front of the site (window.ExmentBlockedNotice of Exment says so) closes the dialog and
 * shows that notice; any other failure shows admin.delete_failed in the dialog.
 */
class DeleteRequestErrorTest extends TestCase
{
    /**
     * The scripts with a delete confirmed in a dialog.
     *
     * @return array<string, array{string}>
     */
    public static function deleteScripts(): array
    {
        return [
            'grid row' => ['src/Grid/Displayers/Actions.php'],
            'grid batch' => ['src/Grid/Tools/BatchDelete.php'],
            'form' => ['src/Form/Tools.php'],
            'show' => ['src/Show/Tools.php'],
            'widget grid row' => ['src/Widgets/Grid/Displayers/Actions.php'],
            'widget grid batch' => ['src/Widgets/Grid/Tools/BatchDelete.php'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('deleteScripts')]
    public function testEveryDeleteDialogHasTheErrorHandler(string $file): void
    {
        $source = (string) file_get_contents(__DIR__.'/../'.$file);

        $this->assertStringContainsString('DeleteRequestError::script()', $source);
        // in the options of the $.ajax call, after its success handler
        $this->assertMatchesRegularExpression('/resolve\(data\);\s*\},\s*\{\$deleteError\}\s*\}\);/', $source);
    }

    public function testTheScriptIsAnOptionOfTheCall(): void
    {
        $script = DeleteRequestError::script();

        $this->assertStringStartsWith('error: function (xhr) {', $script);
        $this->assertStringContainsString('isBlockedXhr(xhr)', $script);
        $this->assertStringContainsString('resolve();', $script);
        $this->assertStringContainsString(json_encode(trans('admin.delete_failed'), JSON_UNESCAPED_UNICODE), $script);
    }

    public function testTheMessageIsAStringOfTheScript(): void
    {
        app('translator')->addLines(['admin.delete_failed' => 'a "quote" </script> \'x\''], app()->getLocale());

        $script = DeleteRequestError::script();

        $this->assertStringNotContainsString('</script>', $script);
        $this->assertStringContainsString('\u003C\/script\u003E', $script);
    }

    /**
     * Runs the handler with node (on the CI runner) on stand-ins of the page.
     */
    public function testWhatTheHandlerDoes(): void
    {
        $node = trim((string) shell_exec('command -v node 2>/dev/null'));
        if ($node === '') {
            $this->markTestSkipped('node is not installed');
        }

        $failed = trans('admin.delete_failed');
        $options = 'var options = {'.DeleteRequestError::script().'};';
        $harness = <<<'JS'
var timers = [];
function setTimeout(f) { timers.push(f); }
var window = {};
function run(notice, status) {
    window.ExmentBlockedNotice = notice;
    var shown = [];
    if (notice) { notice.fromXhr = function (xhr, method, url) { shown.push([xhr.status, method, url]); }; }
    var out = {called: false, args: null};
    var resolve = function () { out.called = true; out.args = Array.prototype.slice.call(arguments); };
    timers = [];
    (new Function('window', 'resolve', 'setTimeout', OPTIONS + ' return options;'))(window, resolve, setTimeout)
        .error.call({type: 'POST', url: '/admin/users/3'}, {status: status});
    timers.forEach(function (f) { f(); });
    out.shown = shown;
    return out;
}
var result = {
    blocked: run({isBlockedXhr: function (xhr) { return xhr.status === 403; }}, 403),
    exment: run({isBlockedXhr: function () { return false; }}, 403),
    noNotice: run(undefined, 500),
    throws: run({isBlockedXhr: function () { throw new Error('x'); }}, 403)
};
process.stdout.write(JSON.stringify(result));
JS;
        $file = tempnam(sys_get_temp_dir(), 'delete_error_').'.js';
        file_put_contents($file, 'var OPTIONS = '.json_encode($options).";\n".$harness);
        try {
            $output = (string) shell_exec(escapeshellarg($node).' '.escapeshellarg($file).' 2>&1');
        } finally {
            @unlink($file);
        }
        $result = json_decode($output, true);
        $this->assertIsArray($result, $output);

        // refused before the site: the dialog closes with nothing more, and the notice is shown
        $this->assertTrue($result['blocked']['called']);
        $this->assertSame([], $result['blocked']['args']);
        $this->assertSame([[403, 'POST', '/admin/users/3']], $result['blocked']['shown']);

        // any other failure: the dialog closes and the failure is said
        foreach (['exment', 'noNotice', 'throws'] as $case) {
            $this->assertTrue($result[$case]['called'], $case);
            $this->assertSame([['status' => false, 'message' => $failed]], $result[$case]['args'], $case);
            $this->assertSame([], $result[$case]['shown'], $case);
        }
    }
}

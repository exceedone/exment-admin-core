<?php

namespace ExmentAdminCore\Admin\Actions;

/**
 * The error handler of the ajax call of a delete that is confirmed in a dialog (swal with
 * preConfirm and showLoaderOnConfirm). Without it a failed call left the dialog turning for good.
 *
 * - An answer refused before it reached the site (a firewall, a proxy): when the page has the
 *   notice of Exment (window.ExmentBlockedNotice) and its isBlockedXhr(xhr) says so, the dialog is
 *   closed and that notice is shown.
 * - Any other failure: the dialog shows admin.delete_failed.
 */
class DeleteRequestError
{
    /**
     * The `error:` option of the $.ajax call, for a script where `resolve` is the resolve of the
     * promise that preConfirm returns.
     *
     * @return string
     */
    public static function script(): string
    {
        $failed = json_encode(trans('admin.delete_failed'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);

        return <<<SCRIPT
error: function (xhr) {
                    var settings = this;
                    var notice = window.ExmentBlockedNotice;
                    var blocked = false;
                    if (notice && typeof notice.isBlockedXhr === 'function') {
                        try { blocked = !!notice.isBlockedXhr(xhr); } catch (e) { blocked = false; }
                    }
                    if (blocked) {
                        // the notice says what happened; after the handler of the page, which may have shown it already
                        if (typeof notice.fromXhr === 'function') {
                            setTimeout(function () {
                                try { notice.fromXhr(xhr, settings && settings.type, settings && settings.url); } catch (e) { }
                            }, 0);
                        }
                        // closes the dialog with nothing more to show
                        resolve();
                        return;
                    }
                    resolve({status: false, message: {$failed}});
                }
SCRIPT;
    }
}

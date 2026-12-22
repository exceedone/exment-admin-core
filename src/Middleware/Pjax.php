<?php

namespace ExmentAdminCore\Admin\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\MessageBag;
use Illuminate\Support\Str;
use ExmentAdminCore\Admin\Facades\Admin;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Response;

class Pjax
{
    /**
     * Handle an incoming request.
     *
     * @param Request $request
     * @param Closure $next
     *
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $response = $next($request);

        if (!$request->pjax() || $request->wantsJson() || $response->isRedirection() || Admin::guard()->guest()) {
            return $response;
        }

        if (!$response->isSuccessful()) {
            return $this->handleErrorResponse($response);
        }

        try {
            $this->filterResponse($response, $request->header('X-PJAX-CONTAINER'))
                ->setUriHeader($response, $request);
        } catch (\Exception $exception) {
        }

        return $response;
    }

    /**
     * Send a response through this middleware.
     *
     * @param Response $response
     *
     * @return void
     */
    public static function respond(Response $response)
    {
        $next = function () use ($response) {
            return $response;
        };

        /** @phpstan-ignore-next-line https://phpstan.org/blog/solving-phpstan-error-unsafe-usage-of-new-static */
        (new static())->handle(Request::capture(), $next)->send();

        exit;
    }

    /**
     * Handle Response with exceptions.
     *
     * @param \Illuminate\Http\Response $response
     *
     * @return \Illuminate\Http\RedirectResponse|Response
     */
    protected function handleErrorResponse(Response $response)
    {
        // a response that is not successful without an exception (a page that answers 404 or 403 itself, as the page
        // of a feature that is turned off): sent as it is; the pjax request then loads the whole page and shows it
        $exception = $response->exception ?? null;
        if (!$exception instanceof \Throwable) {
            return $response;
        }

        $error = new MessageBag([
            'type'    => get_class($exception),
            'message' => $exception->getMessage(),
            'file'    => $exception->getFile(),
            'line'    => $exception->getLine(),
        ]);

        return back()->withInput(\ExmentAdminCore\Admin\Form::getFlashInput())->withErrors($error, 'exception');
    }

    /**
     * Prepare the PJAX-specific response content.
     *
     * @param Response $response
     * @param string   $container
     *
     * @return $this
     */
    protected function filterResponse(Response $response, $container)
    {
        $input = $response->getContent();

        $title = $this->makeFromBetween($input, '<title>', '</title>', true);
        $title = !empty($title) ? '<title>' . $title . '</title>' : '';

        // The marked-out content is the raw HTML of the page, already UTF-8, so it is sent as is.
        // Decoding its numeric entities here would turn escaped user input such as "&#60;" into real tags.
        $content = $this->makeFromBetween($input, '<!--start-pjax-container-->', '<!--end-pjax-container-->');

        if (empty($content)) {
            // try dom-crwawler
            // this is much slower though
            $crawler = new Crawler($input);
            $title = $this->makeTitle($crawler);
            $content = $this->fetchContents($crawler, $container);
        }

        /*
        if (empty($content)) {
            abort(422);
        }
        */


        $response->setContent(
            $title . $content
        );

        return $this;
    }

    /**
     * Prepare an HTML title tag.
     *
     * @param Crawler $crawler
     *
     * @return string
     */
    protected function makeTitle($crawler)
    {
        $pageTitle = $crawler->filter('head > title')->html();

        return "<title>{$pageTitle}</title>";
    }

    /**
     * Take the text between two markers.
     *
     * $firstOnly stops at the first closing marker instead of the last one.
     * The container markers want the last one, because the body they wrap may
     * legitimately repeat the opening marker; the title wants the first.
     *
     * @param string $input
     * @param string $start
     * @param string $end
     * @param bool   $firstOnly
     *
     * @return string
     */
    protected function makeFromBetween($input, $start, $end, $firstOnly = false)
    {
        $str = '';
        if (Str::contains($input, $start)) {
            $str = $firstOnly
                ? Str::betweenFirst($input, $start, $end)
                : Str::between($input, $start, $end);
        }

        return $str;
    }

    /**
     * Fetch the PJAX-specific HTML from the response.
     *
     * @param Crawler $crawler
     * @param string  $container
     *
     * @return string
     */
    protected function fetchContents($crawler, $container)
    {
        $content = $crawler->filter($container);

        if (!$content->count()) {
            abort(422);
        }

        return $this->decodeUtf8HtmlEntities($content->html());
    }

    /**
     * Turn the numeric entities DomCrawler writes for non-ASCII text back into UTF-8 characters.
     *
     * ASCII entities (code point < 128) are kept: "&#60;" may be escaped user input,
     * and decoding it, for example inside a <script> block, would create real markup.
     *
     * @param string $html
     *
     * @return string
     */
    protected function decodeUtf8HtmlEntities($html)
    {
        return preg_replace_callback('/&#([0-9]+);/', function ($match) {
            $codePoint = (int) $match[1];
            // Keep ASCII, UTF-16 surrogates and values past the last Unicode code point as they are.
            if ($codePoint < 128 || ($codePoint >= 0xD800 && $codePoint <= 0xDFFF) || $codePoint > 0x10FFFF) {
                return $match[0];
            }

            return mb_chr($codePoint, 'UTF-8');
        }, $html);
    }

    /**
     * Set the PJAX-URL header to the current uri.
     *
     * @param \Illuminate\Http\Response $response
     * @param Request  $request
     *
     * @return void
     */
    protected function setUriHeader(Response $response, Request $request)
    {
        $response->header(
            'X-PJAX-URL',
            $request->getRequestUri()
        );
    }
}

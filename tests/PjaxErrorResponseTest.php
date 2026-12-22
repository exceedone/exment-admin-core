<?php

use ExmentAdminCore\Admin\Middleware\Pjax;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/**
 * A pjax request (a link inside a page) whose answer is not successful. A page that answers 404 or 403 itself, without
 * an exception (as a page of a feature that is turned off), called get_class(null) and failed with an error and a log
 * line instead of its answer: it is now sent as it is, and the pjax request loads the whole page and shows it. An
 * answer made from an exception goes back with the exception as before.
 */
class PjaxErrorResponseTest extends TestCase
{
    public function testAnAnswerWithoutAnExceptionIsSentAsItIs(): void
    {
        foreach ([404, 403, 500] as $status) {
            $response = new Response('the page of the status '.$status, $status);

            $answer = $this->handleErrorResponse($response);

            $this->assertSame($response, $answer, "$status: sent as it is");
            $this->assertSame($status, $answer->getStatusCode());
        }
    }

    public function testASymfonyAnswerIsSentAsItIs(): void
    {
        $response = new \Symfony\Component\HttpFoundation\Response('not found', 404);

        $this->assertSame($response, $this->handleErrorResponse($response));
    }

    public function testAnAnswerOfAnExceptionGoesBackWithIt(): void
    {
        $response = new Response('error', 500);
        $response->withException(new \RuntimeException('it failed'));

        $answer = $this->handleErrorResponse($response);

        $this->assertInstanceOf(RedirectResponse::class, $answer);
        $errors = $answer->getSession()->get('errors');
        $this->assertNotNull($errors);
        $this->assertSame('it failed', $errors->getBag('exception')->first('message'));
        $this->assertSame(\RuntimeException::class, $errors->getBag('exception')->first('type'));
    }

    /**
     * @return \Symfony\Component\HttpFoundation\Response
     */
    private function handleErrorResponse(\Symfony\Component\HttpFoundation\Response $response)
    {
        $pjax = new Pjax();
        $method = new \ReflectionMethod($pjax, 'handleErrorResponse');
        $method->setAccessible(true);

        return $method->invoke($pjax, $response);
    }
}

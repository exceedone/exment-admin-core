<?php

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\MessageBag;

if (!function_exists('admin_path')) {
    /**
     * Get admin path.
     *
     * @param string $path
     *
     * @return string
     */
    function admin_path($path = '')
    {
        return ucfirst(config('admin.directory')).($path ? DIRECTORY_SEPARATOR.$path : $path);
    }
}

if (!function_exists('admin_is_valid_url')) {
    /**
     * Null-safe wrapper of UrlGenerator::isValidUrl().
     *
     * PHP 8.1+ deprecates passing null to preg_match() (PHP 9 throws TypeError),
     * so non-string / empty values are rejected before delegating to the framework.
     * Semantics for strings are unchanged ('//cdn', '#', 'mailto:' stay valid).
     *
     * @param mixed $path
     *
     * @return bool
     */
    function admin_is_valid_url($path): bool
    {
        if ($path instanceof \Stringable) {
            $path = (string) $path;
        }

        if (!is_string($path) || $path === '') {
            return false;
        }

        return \Illuminate\Support\Facades\URL::isValidUrl($path);
    }
}

if (!function_exists('admin_url')) {
    /**
     * Get admin url.
     *
     * @param string|null $path
     * @param mixed  $parameters
     * @param bool   $secure
     *
     * @return string
     */
    function admin_url($path = '', $parameters = [], $secure = null)
    {
        if (admin_is_valid_url($path)) {
            return $path;
        }
        
        if(!isset($secure)){
            if(\Request::secure() === true){
                $secure = true;
            }
            else{
                $secure = (config('admin.https') || config('admin.secure'));
            }
        }

        if(boolval($secure)){
            \URL::forceScheme('https');
        }
        if(boolval(config('admin.use_app_url', false))){
            \URL::forceRootUrl(config('app.url'));
        }

        return url(admin_base_path($path), $parameters, $secure);
    }
}

if (!function_exists('admin_base_path')) {
    /**
     * Get admin url.
     *
     * @param string|null $path
     *
     * @return string
     */
    function admin_base_path($path = '')
    {
        $prefix = '/'.trim(config('admin.route.prefix'), '/');

        $prefix = ($prefix == '/') ? '' : $prefix;

        $path = trim($path?? '', '/');

        if (strlen($path) == 0) {
            return $prefix ?: '/';
        }

        return $prefix.'/'.$path;
    }
}

if (!function_exists('admin_message_value')) {
    /**
     * The title or message of admin_toastr(), admin_info() and its siblings, as the message bag keeps it.
     *
     * The messages are shown as text. One marked as HTML - an Htmlable such as
     * Illuminate\Support\HtmlString - is shown as it is. A message bag turns a lone object into an
     * array of its properties, so an Htmlable is kept in an array of one.
     *
     * @param string|Htmlable|array<int, string|Htmlable>|null $value
     *
     * @return string|array<int, string|Htmlable>|array<int, array<string, string>>|null
     */
    function admin_message_value($value)
    {
        // a session kept as JSON (the default of Laravel 13: session.serialization "json") keeps
        // no object: the HTML is kept as ['__html' => ...] and made an HtmlString again when shown
        $json = config('session.serialization', 'php') === 'json';
        if (is_array($value)) {
            // an array of messages, e.g. [new HtmlString(...)] from a package that also supports
            // the versions of before: each Htmlable in it kept the same way (with JSON an object
            // in it would be kept as an empty array, and the message lost)
            if (!$json) {
                return $value;
            }
            return array_map(function ($item) {
                return $item instanceof Htmlable ? ['__html' => (string) $item->toHtml()] : $item;
            }, $value);
        }
        if (!$value instanceof Htmlable) {
            return $value;
        }
        if ($json) {
            return [['__html' => (string) $value->toHtml()]];
        }
        return [$value];
    }
}

if (!function_exists('admin_message_bag')) {
    /**
     * A message bag flashed to the session (admin_toastr(), admin_error() ...) as it comes back:
     * a MessageBag, or its array when the session is kept as JSON (Laravel 13). Null otherwise.
     *
     * @param mixed $value
     *
     * @return MessageBag|null
     */
    function admin_message_bag($value)
    {
        if ($value instanceof MessageBag) {
            return $value;
        }
        if (is_array($value)) {
            return new MessageBag($value);
        }
        return null;
    }
}

if (!function_exists('admin_message_html')) {
    /**
     * A title or message of a message bag to show: an HTML one kept for a JSON session
     * (['__html' => ...], admin_message_value()) as an HtmlString, the others as they are.
     *
     * @param mixed $message
     *
     * @return mixed
     */
    function admin_message_html($message)
    {
        if (is_array($message) && array_key_exists('__html', $message)) {
            return new \Illuminate\Support\HtmlString((string) $message['__html']);
        }
        return $message;
    }
}

if (!function_exists('admin_toastr')) {
    /**
     * Flash a toastr message bag to session.
     *
     * The message is shown as text. To show HTML, pass it as an Htmlable, e.g.
     * admin_toastr(new HtmlString('Saved. <a href="'.e($url).'">Open</a>')), with its variable parts escaped with e().
     *
     * @param string|Htmlable|array<int, string|Htmlable> $message
     * @param string $type
     * @param array<mixed>  $options
     *
     * @return void
     */
    function admin_toastr($message = '', $type = 'success', $options = [])
    {
        $message = admin_message_value($message);

        $toastr = new MessageBag(get_defined_vars());

        session()->flash('toastr', $toastr);
    }
}

if (!function_exists('admin_success')) {
    /**
     * Flash a success message bag to session.
     *
     * @param string|Htmlable|array<int, string|Htmlable> $title
     * @param string|Htmlable|array<int, string|Htmlable> $message shown as text, unless an Htmlable (see admin_info())
     *
     * @return void
     */
    function admin_success($title, $message = '')
    {
        admin_info($title, $message, 'success');
    }
}

if (!function_exists('admin_error')) {
    /**
     * Flash a error message bag to session.
     *
     * @param string|Htmlable|array<int, string|Htmlable> $title
     * @param string|Htmlable|array<int, string|Htmlable> $message shown as text, unless an Htmlable (see admin_info())
     *
     * @return void
     */
    function admin_error($title, $message = '')
    {
        admin_info($title, $message, 'error');
    }
}

if (!function_exists('admin_warning')) {
    /**
     * Flash a warning message bag to session.
     *
     * @param string|Htmlable|array<int, string|Htmlable> $title
     * @param string|Htmlable|array<int, string|Htmlable> $message shown as text, unless an Htmlable (see admin_info())
     *
     * @return void
     */
    function admin_warning($title, $message = '')
    {
        admin_info($title, $message, 'warning');
    }
}

if (!function_exists('admin_info')) {
    /**
     * Flash a message bag to session.
     *
     * The title and the message are shown as text. To show HTML, pass it as an Htmlable, e.g.
     * admin_info($title, new HtmlString(e($text).'<br><a href="'.e($url).'">'.e($label).'</a>')),
     * with its variable parts escaped with e().
     *
     * @param string|Htmlable|array<int, string|Htmlable> $title
     * @param string|Htmlable|array<int, string|Htmlable> $message
     * @param string $type
     *
     * @return void
     */
    function admin_info($title, $message = '', $type = 'info')
    {
        $title = admin_message_value($title);
        $message = admin_message_value($message);

        $message = new MessageBag(get_defined_vars());

        session()->now($type, $message);
    }
}


if (!function_exists('admin_error_once')) {

    /**
     * Flash a error message bag to session once.
     *
     * @param string|Htmlable|array<int, string|Htmlable> $title
     * @param string|Htmlable|array<int, string|Htmlable> $message shown as text, unless an Htmlable (see admin_info())
     *
     * @return void
     */
    function admin_error_once($title, $message = '')
    {
        admin_info_once($title, $message, 'error');
    }
}

if (!function_exists('admin_warning_once')) {

    /**
     * Flash a warning message bag to session once.
     *
     * @param string|Htmlable|array<int, string|Htmlable> $title
     * @param string|Htmlable|array<int, string|Htmlable> $message shown as text, unless an Htmlable (see admin_info())
     *
     * @return void
     */
    function admin_warning_once($title, $message = '')
    {
        admin_info_once($title, $message, 'warning');
    }
}

if (!function_exists('admin_info_once')) {

    /**
     * Flash a message bag to session once.
     *
     * @param string|Htmlable|array<int, string|Htmlable> $title
     * @param string|Htmlable|array<int, string|Htmlable> $message shown as text, unless an Htmlable (see admin_info())
     * @param string $type
     *
     * @return void
     */
    function admin_info_once($title, $message = '', $type = 'info')
    {
        $title = admin_message_value($title);
        $message = admin_message_value($message);

        $message = new MessageBag(get_defined_vars());

        View::share("alert_$type", $message);
    }
}

if (!function_exists('admin_asset')) {
    /**
     * @param $path
     *
     * @return string
     */
    function admin_asset($path)
    {
        $url = (config('admin.https') || config('admin.secure')) ? secure_asset($path) : asset($path);
        if (!is_string($path) || $path === '' || admin_is_valid_url($path)) {
            return $url;
        }

        $assetPath = public_path(substr($path, 0, strcspn($path, '?#')));

        if (is_file($assetPath)) {
            $parts = explode('#', $url, 2);
            $url = $parts[0].(strpos($parts[0], '?') === false ? '?' : '&').'v='.filemtime($assetPath);
            if (isset($parts[1])) {
                $url .= '#'.$parts[1];
            }
        }

        return $url;
    }
}

if (!function_exists('admin_trans')) {
    /**
     * Translate the given message.
     *
     * @param string $key
     * @param array<mixed> $replace
     * @param string $locale
     *
     * @return string|null
     */
    function admin_trans($key = null, $replace = [], $locale = null)
    {
        $line = __($key, $replace, $locale);

        if (!is_string($line)) {
            return $key;
        }

        return $line;
    }
}

if (!function_exists('array_delete')) {
    /**
     * Delete from array by value.
     *
     * @param array<mixed> $array
     * @param mixed $value
     *
     * @return void
     */
    function array_delete(&$array, $value)
    {
        $value = \Illuminate\Support\Arr::wrap($value);

        foreach ($array as $index => $item) {
            if (in_array($item, $value)) {
                unset($array[$index]);
            }
        }
    }
}

if (!function_exists('class_uses_deep')) {
    /**
     * To get ALL traits including those used by parent classes and other traits.
     *
     * @param object|string $class
     * @param bool $autoload
     *
     * @return array<mixed>
     */
    function class_uses_deep($class, $autoload = true)
    {
        $traits = [];

        do {
            $traits = array_merge(class_uses($class, $autoload), $traits);
        } while ($class = get_parent_class($class));

        foreach ($traits as $trait => $same) {
            $traits = array_merge(class_uses($trait, $autoload), $traits);
        }

        return array_unique($traits);
    }
}

if (!function_exists('admin_dump')) {
    /**
     * @param mixed $var
     *
     * @return string
     */
    function admin_dump($var)
    {
        ob_start();

        dump(...func_get_args());

        $contents = ob_get_contents();

        ob_end_clean();

        return $contents;
    }
}

if (!function_exists('file_size')) {
    /**
     * Convert file size to a human readable format like `100mb`.
     *
     * @param int $bytes
     *
     * @return string
     *
     * @see https://stackoverflow.com/a/5501447/9443583
     */
    function file_size($bytes)
    {
        if ($bytes >= 1073741824) {
            $bytes = number_format($bytes / 1073741824, 2).' GB';
        } elseif ($bytes >= 1048576) {
            $bytes = number_format($bytes / 1048576, 2).' MB';
        } elseif ($bytes >= 1024) {
            $bytes = number_format($bytes / 1024, 2).' KB';
        } elseif ($bytes > 1) {
            $bytes = $bytes.' bytes';
        } elseif ($bytes == 1) {
            $bytes = $bytes.' byte';
        } else {
            $bytes = '0 bytes';
        }

        return $bytes;
    }
}

if (!function_exists('prepare_options')) {
    /**
     * @param array<mixed> $options
     *
     * @return array<mixed>
     */
    function prepare_options(array $options)
    {
        $original = [];
        $toReplace = [];

        foreach ($options as $key => &$value) {
            if (is_array($value)) {
                $subArray = prepare_options($value);
                $value = $subArray['options'];
                $original = array_merge($original, $subArray['original']);
                $toReplace = array_merge($toReplace, $subArray['toReplace']);
            } elseif (strpos($value, 'function(') === 0) {
                $original[] = $value;
                $value = "%{$key}%";
                $toReplace[] = "\"{$value}\"";
            }
        }

        return compact('original', 'toReplace', 'options');
    }
}

if (!function_exists('json_encode_options')) {
    /**
     * @param array<mixed> $options
     *
     * @return string
     *
     * @see http://web.archive.org/web/20080828165256/http://solutoire.com/2008/06/12/sending-javascript-functions-over-json/
     */
    function json_encode_options(array $options)
    {
        $data = prepare_options($options);

        $json = json_encode($data['options']);

        return str_replace($data['toReplace'], $data['original'], $json);
    }
    
    if (!function_exists('strcmp_ex')) {
        /**
         * Wrapper for strcmp that throws when an error occurs.
         *
         * @param ?string $string1  compare string data 1
         * @param ?string $string2  compare string data 2
         *
         * @return int
         */
        function strcmp_ex(?string $string1, ?string $string2): int
        {
            $string1 = $string1?? '';
            $string2 = $string2?? '';

            return strcmp($string1, $string2);
        }
    }
    
    if (!function_exists('strpos_ex')) {
        /**
         * Wrapper for strpos that throws when an error occurs.
         *
         * @param ?string $haystack string to search
         * @param string  $needle   search string
         * @param int     $offset   search start position in the string
         *
         * @return int|false
         */
        function strpos_ex(?string $haystack, string $needle, int $offset = 0): int|false
        {
            $haystack = $haystack?? '';

            return strpos($haystack, $needle, $offset);
        }
    }
    
    if (!function_exists('strlen_ex')) {
        /**
         * Wrapper for strlen that throws when an error occurs.
         *
         * @param ?string $string  String to check the length
         *
         * @return int
         */
        function strlen_ex(?string $string): int
        {
            $string = $string?? '';

            return strlen($string);
        }
    }
    
    if (!function_exists('ucfirst_ex')) {
        /**
         * Wrapper for ucfirst that throws when an error occurs.
         *
         * @param ?string $string  input string
         *
         * @return string
         */
        function ucfirst_ex(?string $string): string
        {
            $string = $string?? '';

            return ucfirst($string);
        }
    }
    
    if (!function_exists('explode_ex')) {
        /**
         * Wrapper for explode that throws when an error occurs.
         *
         * @param string $separator Delimited string
         * @param string|null $string Input string
         * @param int $limit Number of elements in the return array
         *
         * @return array<string>
         */
        function explode_ex(string $separator, ?string $string, int $limit = PHP_INT_MAX): array
        {
            $string = $string?? '';

            return explode($separator, $string, $limit);
        }
    }
    
    if (!function_exists('parse_url_ex')) {
        /**
         * Wrapper for parse_url that throws when an error occurs.
         *
         * @param string|null $url parse target URL
         * @param int $component get only a specific URL component
         *
         * @return array<string>|string|false|null
         */
        function parse_url_ex(?string $url, int $component = -1)
        {
            $url = $url?? '';

            return parse_url($url, $component);
        }
    }
    
    if (!function_exists('htmlentities_ex')) {
        /**
         * Wrapper for htmlentities that throws when an error occurs.
         *
         * @param ?string $string   input value
         * @param int     $flags    A bit mask that combines flags. 
         *                          Specifies quotes, invalid code unit sequences, and document type handling.
         * @param ?string $encoding Defines the encoding used when converting characters.
         * @param bool    $double_encode If double_encode is turned off, PHP will not encode existing html entities.
         *
         * @return string
         */
        function htmlentities_ex(
            ?string $string,
            int $flags = ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401,
            ?string $encoding = null,
            bool $double_encode = true): string
        {
            $string = $string?? '';

            return htmlentities($string, $flags, $encoding, $double_encode);
        }
    }
    
    
    if (!function_exists('htmlspecialchars_ex')) {
        /**
         * Wrapper for htmlspecialchars that throws when an error occurs.
         *
         * @param ?string $string   input value
         * @param int     $flags    A bit mask that combines flags. 
         *                          Specifies quotes, invalid code unit sequences, and document type handling.
         * @param ?string $encoding Defines the encoding used when converting characters.
         * @param bool    $double_encode If double_encode is turned off, PHP will not encode existing html entities.
         *
         * @return string
         */
        function htmlspecialchars_ex(
            ?string $string,
            int $flags = ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401,
            ?string $encoding = null,
            bool $double_encode = true
        ): string
        {
            $string = $string?? '';

            return htmlspecialchars($string, $flags, $encoding, $double_encode);
        }
    }
    
    if (!function_exists('str_replace_ex')) {
        /**
         * Wrapper for str_replace that throws when an error occurs.
         *
         * @param array<string>|string $search search string or array
         * @param array<string>|string|null $replace replace string or array
         * @param string|array<string>|null $subject string or array to be searched / replaced.
         * @param int|null $count The number of matched and replaced locations is stored here.
         * @return string|array<string>
         */
        function str_replace_ex(
            array|string $search,
            array|string|null $replace = null,
            string|array|null $subject = null,
            ?int &$count = null
        ): string|array
        {
            $replace = $replace?? '';
            $subject = $subject?? '';
            return str_replace($search, $replace, $subject, $count);
        }
    }
    
    if (!function_exists('preg_match_ex')) {
        /**
         * Wrapper for preg_match that throws when an error occurs.
         *
         * @param string  $pattern A string that represents the pattern to search for
         * @param ?string $subject input value
         * @param array<string>   $matches If matches is specified, the search results will be assigned.
         * @param int     $flags   mattching type flags. 
         * @param int     $offset  Specify the start position of the search (in bytes)
         *
         * @return int|false
         */
        function preg_match_ex(
            string $pattern,
            ?string $subject,
            ?array &$matches = null,
            int $flags = 0,
            int $offset = 0
        ): int|false
        {
            $subject = $subject?? '';

            /** @phpstan-ignore-next-line Parameter #4 $flags of function preg_match expects TFlags of 0|256|512|768, int given. */
            return preg_match($pattern, $subject, $matches, $flags, $offset);
        }
    }
}

if (!function_exists('admin_get_route')) {
    function admin_get_route(string $name): string
    {
        return config('admin.route.prefix').'.'.$name;
    }
}

if (!function_exists('admin_id_selector')) {
    /**
     * A CSS selector that finds an element by its id: [id="..."], not #...
     *
     * "#id" is not a valid selector when the id starts with a digit (the filters given a closure
     * get an md5 id, e.g. "47cbbfc5..._start"), and document.querySelector() throws on it.
     * jQuery's $('#id') did not, as it looks the id up with getElementById.
     *
     * @param string $id
     *
     * @return string
     */
    function admin_id_selector($id): string
    {
        // a CSS string: the backslash and the quote are escaped, a line break is "\a "
        $escaped = strtr(strval($id), [
            '\\' => '\\\\',
            '"' => '\\"',
            "\r" => '\\d ',
            "\n" => '\\a ',
            "\f" => '\\c ',
        ]);

        return '[id="'.$escaped.'"]';
    }
}

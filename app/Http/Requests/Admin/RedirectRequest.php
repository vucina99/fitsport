<?php

namespace App\Http\Requests\Admin;

use App\Models\Redirect;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Throwable;

/**
 * Old-site URL redirect. Rejects chains/loops, admin paths and paths that
 * belong to a live page of the new site (a redirect would hide that page).
 */
class RedirectRequest extends FormRequest
{
    private const RESERVED_PREFIXES = ['/admin', '/build', '/storage', '/up'];

    public function authorize(): bool
    {
        $redirect = $this->route('redirect');

        return $redirect instanceof Redirect
            ? (bool) $this->user()?->can('update', $redirect)
            : (bool) $this->user()?->can('create', Redirect::class);
    }

    protected function prepareForValidation(): void
    {
        $from = $this->input('from_path');
        $to = $this->input('to_path');

        $this->merge([
            'from_path' => is_string($from) && trim($from) !== '' && str_starts_with(trim($from), '/')
                ? Redirect::normalizePath(trim($from))
                : $from,
            'to_path' => is_string($to) ? trim($to) : $to,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $redirect = $this->route('redirect');

        return [
            'from_path' => [
                'required', 'string', 'max:255', 'starts_with:/',
                Rule::unique('redirects', 'from_path')->ignore($redirect instanceof Redirect ? $redirect->id : null),
            ],
            'to_path' => ['required', 'string', 'max:2048', 'regex:#^(/(?!/)|https?://)#i'],
            'status_code' => ['required', 'integer', Rule::in(Redirect::STATUS_CODES)],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $from = (string) $this->input('from_path');
                $to = (string) $this->input('to_path');

                if ($from === '/' || $this->isReserved($from)) {
                    $validator->errors()->add('from_path', 'Ova putanja ne može biti preusmerena.');

                    return;
                }

                if ($this->isLiveStaticPage($from)) {
                    $validator->errors()->add('from_path', 'Ova putanja pripada postojećoj stranici sajta i ne može biti preusmerena.');

                    return;
                }

                if (! str_starts_with($to, '/') && filter_var($to, FILTER_VALIDATE_URL) === false) {
                    $validator->errors()->add('to_path', 'Odredište mora biti putanja na sajtu (/kontakt) ili ispravna adresa (https://...).');

                    return;
                }

                $redirect = $this->route('redirect');
                $ignoreId = $redirect instanceof Redirect ? $redirect->id : null;

                if ($this->boolean('is_active') && $this->isInternal($to) && Redirect::wouldCreateChain($from, $to, $ignoreId)) {
                    $validator->errors()->add('to_path', 'Ovo preusmerenje bi napravilo lanac ili petlju. Usmerite staru adresu direktno na krajnju stranicu.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'from_path' => 'stara putanja',
            'to_path' => 'odredište',
            'status_code' => 'tip preusmerenja',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'from_path.starts_with' => 'Stara putanja mora počinjati kosom crtom (/).',
            'from_path.unique' => 'Za ovu putanju već postoji preusmerenje.',
            'to_path.regex' => 'Odredište mora biti putanja na sajtu (/kontakt) ili ispravna adresa (https://...).',
        ];
    }

    /**
     * @return array{from_path: string, to_path: string, status_code: int, is_active: bool}
     */
    public function attributesForModel(): array
    {
        return [
            'from_path' => (string) $this->validated('from_path'),
            'to_path' => (string) $this->validated('to_path'),
            'status_code' => (int) $this->validated('status_code'),
            'is_active' => $this->boolean('is_active'),
        ];
    }

    private function isInternal(string $to): bool
    {
        if (str_starts_with($to, '/')) {
            return true;
        }

        $host = parse_url($to, PHP_URL_HOST);
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        return is_string($host) && is_string($appHost) && strcasecmp($host, $appHost) === 0;
    }

    private function isReserved(string $path): bool
    {
        foreach (self::RESERVED_PREFIXES as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Static public routes (no parameters) such as /kontakt. Parameterised
     * routes (e.g. /lokacije/{slug}) stay redirectable for old slugs.
     */
    private function isLiveStaticPage(string $path): bool
    {
        try {
            $route = Route::getRoutes()->match(Request::create($path, 'GET'));
        } catch (Throwable) {
            return false;
        }

        return ! $route->isFallback && $route->parameterNames() === [];
    }
}

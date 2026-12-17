<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Festivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FestivityController extends Controller
{
    public function index(): Response
    {
        $forced = Festivity::settingTheme();

        $mode = match (true) {
            $forced === Festivity::NONE => Festivity::NONE,
            in_array($forced, array_keys(Festivity::themes()), true) => $forced,
            default => 'auto',
        };

        $schedule = Festivity::schedule();
        $schedulePayload = [];

        foreach (array_keys(Festivity::themes()) as $key) {
            $schedulePayload[$key] = $schedule[$key] ?? ['start' => '', 'end' => ''];
        }

        return Inertia::render('Admin/Festivity', [
            'mode' => $mode,
            'active_theme' => Festivity::theme(),
            'themes' => Festivity::themes(),
            'base_themes' => Festivity::baseThemes(),
            'schedule' => $schedulePayload,
            'extra_schedule' => Festivity::extraSchedule(),
            'year' => Festivity::newYearYear(),
            'image_slots' => Festivity::IMAGE_SLOTS,
            'images' => $this->imagesPayload(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mode' => ['required', 'string', 'in:auto,'.Festivity::NONE.','.implode(',', array_keys(Festivity::themes()))],
        ]);

        Setting::set(Festivity::SETTING_THEME, $data['mode']);

        return back()->with('success', 'Festividad actualizada.');
    }

    public function updateYear(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'between:2000,2100'],
        ]);

        Setting::set(Festivity::SETTING_YEAR, (string) $data['year']);

        return back()->with('success', 'Año de Año Nuevo actualizado.');
    }

    public function updateSchedule(Request $request): RedirectResponse
    {
        $themeKeys = array_keys(Festivity::themes());

        $rules = ['schedule' => ['required', 'array']];

        foreach ($themeKeys as $key) {
            $rules["schedule.{$key}.start"] = ['nullable', 'regex:/^\d{2}-\d{2}$/'];
            $rules["schedule.{$key}.end"] = ['nullable', 'regex:/^\d{2}-\d{2}$/'];
        }

        $data = $request->validate($rules, [
            'schedule.*.start.regex' => 'Usá el formato MM-DD (ej: 12-10).',
            'schedule.*.end.regex' => 'Usá el formato MM-DD (ej: 12-26).',
        ]);

        $schedule = [];

        foreach ($themeKeys as $key) {
            $start = (string) ($data['schedule'][$key]['start'] ?? '');
            $end = (string) ($data['schedule'][$key]['end'] ?? '');

            // Sin fechas = esta festividad no se activa sola por fecha.
            if ($start === '' && $end === '') {
                continue;
            }

            if (! Festivity::isValidMmDd($start) || ! Festivity::isValidMmDd($end)) {
                return back()->withErrors([
                    "schedule.{$key}" => "Fechas inválidas para {$key}: usá MM-DD real (inicio y fin).",
                ])->withInput();
            }

            $schedule[$key] = ['start' => $start, 'end' => $end];
        }

        Setting::set(Festivity::SETTING_SCHEDULE, json_encode($schedule));

        return back()->with('success', 'Programación por fechas guardada.');
    }

    public function storeCustomTheme(Request $request): RedirectResponse
    {
        $baseThemes = array_keys(Festivity::baseThemes());

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'base_theme' => ['required', 'string', 'in:'.implode(',', $baseThemes)],
        ], [
            'name.required' => 'Escribí el nombre de la festividad.',
            'name.max' => 'El nombre puede tener hasta 60 caracteres.',
            'base_theme.required' => 'Elegí un estilo visual base.',
            'base_theme.in' => 'El estilo visual seleccionado no es válido.',
        ]);

        $name = trim($data['name']);
        $this->ensureNameIsAvailable($name);

        Festivity::createCustomTheme($name, $data['base_theme']);

        return back()->with('success', 'Festividad personalizada creada.');
    }

    public function updateThemeName(Request $request, string $theme): RedirectResponse
    {
        abort_unless(Festivity::hasTheme($theme), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
        ], [
            'name.required' => 'Escribí el nombre de la festividad.',
            'name.max' => 'El nombre puede tener hasta 60 caracteres.',
        ]);

        $name = trim($data['name']);
        $this->ensureNameIsAvailable($name, $theme);

        Festivity::renameTheme($theme, $name);

        return back()->with('success', 'Nombre actualizado.');
    }

    public function storeExtraDate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'start' => ['required', 'regex:/^\d{2}-\d{2}$/'],
            'end' => ['required', 'regex:/^\d{2}-\d{2}$/'],
        ], [
            'name.required' => 'Escribí el nombre de la festividad.',
            'name.max' => 'El nombre puede tener hasta 60 caracteres.',
            'start.required' => 'Indicá la fecha de inicio.',
            'start.regex' => 'Usá el formato MM-DD (ej: 12-10).',
            'end.required' => 'Indicá la fecha de fin.',
            'end.regex' => 'Usá el formato MM-DD (ej: 12-26).',
        ]);

        if (! Festivity::isValidMmDd($data['start']) || ! Festivity::isValidMmDd($data['end'])) {
            return back()->withErrors([
                'start' => 'Fechas inválidas: usá MM-DD real (inicio y fin).',
            ])->withInput();
        }

        $name = trim($data['name']);
        $theme = Festivity::findThemeByName($name);
        $created = false;

        if ($theme === null) {
            $theme = Festivity::createCustomTheme($name);
            $created = true;
        }

        $entries = Festivity::extraSchedule();
        $entries[] = [
            'id' => (string) Str::uuid(),
            'theme' => $theme,
            'start' => $data['start'],
            'end' => $data['end'],
        ];

        Setting::set(Festivity::SETTING_EXTRA_SCHEDULE, json_encode($entries));

        return back()->with('success', $created ? 'Festividad y fecha agregadas.' : 'Fecha agregada.');
    }

    public function destroyExtraDate(string $id): RedirectResponse
    {
        $entries = Festivity::extraSchedule();
        $remaining = array_values(array_filter($entries, fn (array $entry) => $entry['id'] !== $id));

        abort_if(count($remaining) === count($entries), 404);

        Setting::set(Festivity::SETTING_EXTRA_SCHEDULE, json_encode($remaining));

        return back()->with('success', 'Fecha eliminada.');
    }

    public function destroy(string $theme): RedirectResponse
    {
        abort_unless(Festivity::hasTheme($theme), 404);

        $schedule = Festivity::schedule();
        unset($schedule[$theme]);
        Setting::set(Festivity::SETTING_SCHEDULE, json_encode($schedule));

        if (Festivity::isCustomTheme($theme)) {
            Festivity::deleteCustomTheme($theme);
        } else {
            // Conservamos la definición integrada, pero la quitamos del panel,
            // el calendario, el modo activo y sus imágenes propias.
            $disabled = Festivity::disabledThemes();
            $disabled[] = $theme;
            Setting::set(Festivity::SETTING_DISABLED, json_encode(array_values(array_unique($disabled))));

            if (Festivity::settingTheme() === $theme) {
                Setting::set(Festivity::SETTING_THEME, 'auto');
            }
        }

        $dir = public_path('images/festivity/'.$theme);

        if (is_dir($dir)) {
            File::deleteDirectory($dir);
        }

        return back()->with('success', 'Festividad eliminada.');
    }

    public function uploadImage(Request $request, string $theme, string $slot): RedirectResponse
    {
        $this->ensureThemeAndSlot($theme, $slot);

        $rules = ['image' => ['required', 'image', 'max:4096']];

        // La decoración de tarjetas necesita transparencia real.
        $rules['image'][] = $slot === 'card-overlay'
            ? 'mimes:png,webp'
            : 'mimes:jpg,jpeg,png,webp';

        $request->validate($rules);

        $file = $request->file('image');
        $extension = strtolower($file->extension() ?: 'png');
        $extension = $extension === 'jpeg' ? 'jpg' : $extension;

        $dir = public_path('images/festivity/'.$theme);
        File::ensureDirectoryExists($dir);

        $targetName = $slot.'.'.$extension;
        $existing = glob($dir.'/'.$slot.'.*') ?: [];

        // `move` sobrescribe si la extensión coincide; luego se borran las variantes anteriores.
        $file->move($dir, $targetName);

        foreach ($existing as $old) {
            if (is_file($old) && realpath($old) !== realpath($dir.'/'.$targetName)) {
                @unlink($old);
            }
        }

        return back()->with('success', 'Imagen actualizada.');
    }

    public function downloadImage(string $theme, string $slot): BinaryFileResponse
    {
        $this->ensureThemeAndSlot($theme, $slot);

        $path = Festivity::downloadableImagePath($theme, $slot);

        abort_if($path === null, 404);

        $extension = pathinfo($path, PATHINFO_EXTENSION);

        return response()->download($path, $theme.'-'.$slot.($extension ? '.'.$extension : ''));
    }

    public function deleteImage(string $theme, string $slot): RedirectResponse
    {
        $this->ensureThemeAndSlot($theme, $slot);

        $dir = public_path('images/festivity/'.$theme);
        $matches = is_dir($dir) ? (glob($dir.'/'.$slot.'.*') ?: []) : [];

        foreach ($matches as $match) {
            if (is_file($match)) {
                @unlink($match);
            }
        }

        return back()->with('success', 'Imagen eliminada.');
    }

    /**
     * @return array<string, array<string, array{url: string|null, download_url: string, has_image: bool, custom: bool}>>
     */
    private function imagesPayload(): array
    {
        $payload = [];

        foreach (array_keys(Festivity::themes()) as $theme) {
            $payload[$theme] = [];

            foreach (array_keys(Festivity::IMAGE_SLOTS) as $slot) {
                $url = Festivity::imageUrl($theme, $slot);
                $downloadable = Festivity::downloadableImagePath($theme, $slot) !== null;
                $custom = Festivity::imagePath($theme, $slot) !== null;

                $payload[$theme][$slot] = [
                    'url' => $url,
                    'download_url' => route('admin.festivity.images.download', ['theme' => $theme, 'slot' => $slot]),
                    'has_image' => $downloadable,
                    'custom' => $custom,
                ];
            }
        }

        return $payload;
    }

    private function ensureThemeAndSlot(string $theme, string $slot): void
    {
        abort_unless(Festivity::hasTheme($theme), 404);
        abort_unless(Festivity::hasImageSlot($slot), 404);
    }

    private function ensureNameIsAvailable(string $name, ?string $ignoreTheme = null): void
    {
        $normalized = mb_strtolower($name);

        foreach (Festivity::themes() as $key => $theme) {
            if ($ignoreTheme !== null && $key === $ignoreTheme) {
                continue;
            }

            if (mb_strtolower(trim((string) ($theme['name'] ?? ''))) === $normalized) {
                throw ValidationException::withMessages([
                    'name' => 'Ya existe una festividad con ese nombre.',
                ]);
            }
        }
    }
}

<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use DOMDocument;
use DOMElement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\TwoFactorAuthenticationProvider;

/**
 * Manages two-factor settings, setup, and confirmation actions.
 */
class TwoFactorController extends Controller
{
    /**
     * Show the user's two-factor authentication settings page.
     */
    public function edit(Request $request): Response
    {
        $twoFactorConfirmed = $request->user()->two_factor_confirmed_at !== null;
        $shouldExposeSetupState = $request->user()->two_factor_secret && ! $twoFactorConfirmed;

        return Inertia::render('settings/two-factor-authentication', [
            'twoFactorSecret' => $shouldExposeSetupState ? 'pending-setup' : null,
            'twoFactorQRCode' => $shouldExposeSetupState ? $this->sanitizeQrCodeSvg($request->user()->twoFactorQrCodeSvg()) : '',
            'twoFactorRecoveryCodes' => $shouldExposeSetupState ? $request->user()->recoveryCodes() : [],
            'twoFactorConfirmation' => $twoFactorConfirmed,
        ]);
    }

    /**
     * Confirm the user's pending two-factor setup.
     */
    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string'],
        ]);

        $user = $request->user();

        if (! $user->two_factor_secret) {
            return back()->withErrors([
                'code' => 'Two-factor authentication has not been enabled yet.',
            ]);
        }

        if ($user->two_factor_confirmed_at) {
            return back()->with('status', 'two-factor-authentication-confirmed');
        }

        $isValid = app(TwoFactorAuthenticationProvider::class)->verify(
            decrypt($user->two_factor_secret),
            $request->string('code')->value()
        );

        if (! $isValid) {
            return back()->withErrors([
                'code' => 'The provided two-factor code is invalid.',
            ]);
        }

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
        ])->save();

        // The same event Fortify's own confirm action sends.
        TwoFactorAuthenticationConfirmed::dispatch($user);

        return back()->with('status', 'two-factor-authentication-confirmed');
    }

    private function sanitizeQrCodeSvg(string $svg): string
    {
        $document = new DOMDocument;

        if (! @$document->loadXML($svg, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            return '';
        }

        if ($document->documentElement?->tagName !== 'svg') {
            return '';
        }

        $allowedElements = ['svg', 'g', 'path', 'rect', 'circle', 'line', 'polyline', 'polygon'];
        $allowedAttributes = [
            'xmlns',
            'width',
            'height',
            'viewBox',
            'viewbox',
            'fill',
            'fill-rule',
            'clip-rule',
            'stroke',
            'stroke-width',
            'stroke-linecap',
            'stroke-linejoin',
            'd',
            'x',
            'y',
            'x1',
            'y1',
            'x2',
            'y2',
            'rx',
            'ry',
            'cx',
            'cy',
            'r',
            'points',
        ];

        $this->sanitizeSvgElement($document->documentElement, $allowedElements, $allowedAttributes);

        return $document->saveXML($document->documentElement) ?: '';
    }

    /**
     * @param  array<int, string>  $allowedElements
     * @param  array<int, string>  $allowedAttributes
     */
    private function sanitizeSvgElement(DOMElement $element, array $allowedElements, array $allowedAttributes): void
    {
        foreach (iterator_to_array($element->childNodes) as $child) {
            if (! $child instanceof DOMElement) {
                $element->removeChild($child);

                continue;
            }

            if (! in_array($child->tagName, $allowedElements, true)) {
                $element->removeChild($child);

                continue;
            }

            $this->sanitizeSvgElement($child, $allowedElements, $allowedAttributes);
        }

        foreach (iterator_to_array($element->attributes) as $attribute) {
            if (! in_array($attribute->name, $allowedAttributes, true)) {
                $element->removeAttributeNode($attribute);
            }
        }
    }
}

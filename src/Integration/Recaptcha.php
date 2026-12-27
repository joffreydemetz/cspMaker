<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\CspMaker\Integration;

use JDZ\CspMaker\Policy;

/**
 * Google reCAPTCHA (v2 / v3).
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
final class Recaptcha implements IntegrationInterface
{
    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'recaptcha';
    }

    /**
     * {@inheritDoc}
     */
    public function apply(Policy $policy, array $options = []): void
    {
        // the list of Google's reCAPTCHA FAQ: the paths, not the whole hosts
        $policy
            ->add('script-src', ['https://www.google.com/recaptcha/', 'https://www.gstatic.com/recaptcha/'])
            ->add('frame-src', ['https://www.google.com/recaptcha/', 'https://recaptcha.google.com/recaptcha/'])
            ->add('connect-src', 'https://www.google.com/recaptcha/');
    }
}

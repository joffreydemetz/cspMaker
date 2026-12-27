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
 * Google Analytics (GA4 / gtag.js, loaded through Google Tag Manager).
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
final class GoogleAnalytics implements IntegrationInterface
{
    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'googleAnalytics';
    }

    /**
     * {@inheritDoc}
     */
    public function apply(Policy $policy, array $options = []): void
    {
        // Google's list for Analytics without Ads features (Tag Platform CSP guide): the
        // wildcards cover the regional hosts the hits go to (region1.google-analytics.com,
        // *.analytics.google.com); www.google-analytics.com stays in script-src
        $policy
            ->add('script-src', ['https://www.googletagmanager.com', 'https://www.google-analytics.com'])
            ->add('img-src', ['https://*.google-analytics.com', 'https://www.googletagmanager.com'])
            ->add('connect-src', ['https://*.google-analytics.com', 'https://*.google.com', 'https://www.googletagmanager.com']);
    }
}

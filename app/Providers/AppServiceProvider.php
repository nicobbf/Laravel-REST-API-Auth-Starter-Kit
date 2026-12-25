<?php

namespace App\Providers;

use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::unguard();
        Model::preventLazyLoading();

        $this->overridePasswordResetUrl();
        $this->overrideEmailVerificationUrl();
        $this->configureApiDocumentation();
    }

    private function configureApiDocumentation(): void
    {
        Scramble::afterOpenApiGenerated(function ($openApi): void {
            $openApi->secure(
                SecurityScheme::http('bearer')
                    ->as('sanctum')
                    ->setDescription(<<<'MARKDOWN'
                        Use a Sanctum personal access token. Get one from `POST /api/auth/register` or `POST /api/auth/login`, then copy the `data.token` value from the JSON response.

                        Send it with every protected request in the `Authorization` header:

                        ```http
                        Authorization: Bearer <your-token>
                        ```

                        For example, get the authenticated profile:

                        ```bash
                        curl -X GET 'http://localhost:8000/api/auth/me' \
                          -H 'Accept: application/json' \
                          -H 'Authorization: Bearer <your-token>'
                        ```

                        JavaScript example:

                        ```javascript
                        const token = "<your-token>";

                        const response = await fetch("http://localhost:8000/api/auth/me", {
                          headers: {
                            Accept: "application/json",
                            Authorization: `Bearer ${token}`,
                          },
                        });

                        const result = await response.json();
                        console.log(result);
                        ```

                        Replace `<your-token>` with the actual token and keep it secret. Call `POST /api/auth/logout` with the token to revoke it.
                        MARKDOWN
                    )
                    ->default()
            );
        });
    }

    private function overridePasswordResetUrl(): void
    {
        ResetPassword::createUrlUsing(function (object $notifiable, string $token): string {
            return config('app.frontend_url').'/reset-password'
                .'?token='.$token
                .'&email='.urlencode($notifiable->getEmailForPasswordReset());
        });
    }

    private function overrideEmailVerificationUrl(): void
    {
        VerifyEmail::createUrlUsing(function (object $notifiable): string {
            $verifyUrl = URL::temporarySignedRoute(
                'verification.verify',
                Carbon::now()->addMinutes(Config::get('auth.verification.expire', 60)),
                [
                    'id' => $notifiable->getKey(),
                    'hash' => sha1($notifiable->getEmailForVerification()),
                ]
            );

            return str_replace(
                config('app.url'),
                config('app.frontend_url'),
                $verifyUrl
            );
        });
    }
}

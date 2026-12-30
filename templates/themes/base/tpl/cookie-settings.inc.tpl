{{ $analytics = $this->designModel->analyticsConsent() }}
{if $analytics->isConfigured() OR $is_cookie_consent_bar}
    <details id="cookie-settings" class="panel panel-default" {if $analytics->isConfigured() AND !$analytics->hasChoice()}open{/if}>
        <summary class="panel-heading">
            {lang 'Cookie settings'}
            {if $analytics->isConfigured()}
                · {if $analytics->isAllowed()}{lang 'Optional analytics are on.'}{else}{lang 'Optional analytics are off.'}{/if}
            {/if}
        </summary>
        <div class="panel-body">
            <p>{lang 'We use essential cookies for sign-in, security and site preferences.'}
                <a href="{{ $design->url('page','main','privacy') }}">{lang 'Privacy Policy'}</a>
            </p>
            {if $analytics->isConfigured()}
                <p>
                    {lang 'Analytics helps us understand how visitors use this site. You can use the site either way.'}
                    {lang 'We remember your choice in this browser for up to 180 days. Change it here at any time.'}
                </p>
                <form id="analytics-choice" method="post" action="{{ $design->url('page','main','privacy') }}">
                    <input type="hidden" name="security_token" value="{% $str->escapeAttribute($analytics->formToken()) %}" />
                    <button type="submit" class="btn btn-default" name="analytics_choice" value="decline">{lang 'Reject analytics'}</button>
                    <button type="submit" class="btn btn-default" name="analytics_choice" value="allow">{lang 'Allow analytics'}</button>
                </form>
            {/if}
        </div>
    </details>
{/if}

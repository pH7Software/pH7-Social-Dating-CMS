{if !empty($not_found_title)}
    <section class="page-not-found" aria-labelledby="not-found-title">
        <strong aria-hidden="true">404</strong>
        <h1 id="not-found-title">{% $str->escape($not_found_title) %}</h1>
        <p>{% $error_desc %}</p>
        <div class="recovery-actions">
            <a class="btn btn-primary btn-lg" href="{url_root}">{lang 'Return home'}</a>
            <button type="button" class="btn btn-default btn-lg" onclick="history.back()">{lang 'Go back to the previous page'}</button>
        </div>
        {if !$is_user_auth AND !$is_aff_auth AND !$is_admin_auth}
            <div class="recovery-links">
                <a href="{{ $design->url('user', 'main', 'login') }}">{lang 'Login'}</a>
                <a href="{{ $design->url('user', 'signup', 'step1') }}">{lang 'Join Now'}</a>
            </div>
        {/if}
    </section>
{else}
    <div class="center">
        <div class="empty_state">
            <span class="empty_state_icon" role="img" aria-label="{lang 'Nothing here'}">🫧</span>
            <p>{error_desc}</p>
        </div>
    </div>
{/if}

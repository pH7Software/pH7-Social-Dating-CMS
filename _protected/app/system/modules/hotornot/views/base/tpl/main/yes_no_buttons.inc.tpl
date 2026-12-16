<div class="hon_actions" role="group" aria-label="{lang 'Profile actions'}">
    <a id="hotornot_skip" class="s_tMarg btn btn-danger" rel="nofollow" aria-keyshortcuts="ArrowLeft" href="{{ $design->url('hotornot', 'main', 'rating') }}">
        {lang 'Skip'}
    </a>
    <a
        id="hotornot_interested"
        class="s_tMarg btn btn-success"
        rel="nofollow"
        aria-keyshortcuts="ArrowRight"
        href="{if $is_mail_enabled}{{ $design->url('mail', 'main', 'compose', $data->username) }}{else}{% $str->escapeAttribute($profile_signup_link) %}{/if}"
    >
        {% $str->escape($profile_action_label) %}
    </a>
</div>
{if $is_logged}
    <p class="small center">{lang 'Tip: swipe the profile or use the left and right arrow keys to decide quickly.'}</p>
{/if}

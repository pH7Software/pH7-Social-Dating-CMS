<form id="{if $screen === 'login'}form_login_user{else}form_join_user{/if}" autocomplete="off" class="form-horizontal">
    {if $screen !== 'login'}
        <label for="sample-name">{lang 'First Name'}</label>
        <input class="form-control" id="sample-name" />
        <label for="sample-nickname">{lang 'Your Nickname'}</label>
        <input class="form-control" id="sample-nickname" />
    {/if}
    <label for="sample-email">{lang 'Email'}</label><input class="form-control" id="sample-email" type="email" />
    <label for="sample-secret">{lang 'Password'}</label><input class="form-control" id="sample-secret" type="password" autocomplete="new-password" />
    {if $screen !== 'login'}
        <label><input type="checkbox" /> {% escape(t('I have read and agree to the %0%.', t('Terms of Service'))) %}</label>
    {/if}
    <button class="btn btn-primary" type="submit">
        {if $screen === 'login'}
            {% escape(UserDesignCore::loginButtonLabel(t('Login'))) %}
        {else}
            {% escape(UserDesignCore::signupButtonLabel()) %}
        {/if}
    </button>
</form>

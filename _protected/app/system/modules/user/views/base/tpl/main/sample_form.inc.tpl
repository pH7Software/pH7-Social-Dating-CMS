<form id="{if $screen === 'login'}form_login_user{else}form_join_user{/if}" autocomplete="off" class="form-horizontal">
    {if $screen === 'login'}
        <div class="pfbc-element">
            <label for="sample-email">{lang 'Email'}</label>
            <input class="form-control" id="sample-email" type="email" />
        </div>
        <div class="pfbc-element">
            <label for="sample-secret">{lang 'Password'}</label>
            <input class="form-control" id="sample-secret" type="password" autocomplete="new-password" />
        </div>
        <button class="btn btn-primary" type="submit">{% escape(UserDesignCore::loginButtonLabel(t('Login'))) %}</button>
    {else}
        <div class="pfbc-element">
            <div class="pfbc-label"><label for="sample-name"><strong>*</strong> {lang 'Your First Name'}</label></div>
            <input class="pfbc-textbox" id="sample-name" type="text" required />
        </div>
        <div class="pfbc-element">
            <div class="pfbc-label"><label for="sample-nickname"><strong>*</strong> {lang 'Your Nickname'}</label></div>
            <input class="pfbc-textbox" id="sample-nickname" type="text" required />
        </div>
        <div class="pfbc-element">
            <div class="pfbc-label"><label for="sample-email"><strong>*</strong> {lang 'Your Email'}</label></div>
            <input class="pfbc-textbox" id="sample-email" type="email" required />
        </div>
        <div class="pfbc-element">
            <div class="pfbc-label"><label for="sample-secret"><strong>*</strong> {lang 'Your Password'}</label></div>
            <input class="pfbc-textbox" id="sample-secret" type="password" autocomplete="new-password" required />
        </div>
        {% UserDesignCore::signupPrivacyNotice() %}
        <div class="pfbc-element">
            <div class="pfbc-checkbox">
                <input type="checkbox" id="sample-terms" required />
                <label for="sample-terms">{% UserDesignCore::signupTermsLabel() %}</label>
            </div>
        </div>
        <div class="pfbc-element pfbc-buttons">
            <button class="ui-button" type="submit">{% escape(UserDesignCore::signupButtonLabel()) %}</button>
        </div>
    {/if}
</form>

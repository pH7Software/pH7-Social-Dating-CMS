<div class="col-md-8">
    <p>
        {lang 'Not registered yet?'}<br />
        <a class="underline" href="{{ $design->url('user','signup','step1') }}">
            <strong>{lang 'Join Us Today!'}</strong>
        </a>
    </p>

    {if !empty($studio_sample)}
        {{ $this->display('main/sample_form.inc.tpl', $sample_path) }}
    {else}
        {{ LoginForm::display() }}
    {/if}

    {if empty($studio_sample)}
        <p>
            {{ LostPwdDesignCore::link('user') }}
            {if Framework\Mvc\Model\DbConfig::getSetting('userActivationType') == Registration::EMAIL_ACTIVATION}
                | <a rel="nofollow" href="{{ $design->url('user','main','resendactivation') }}">{lang 'Resend activation email'}</a>
            {/if}
        </p>
    {/if}
</div>

<div class="col-md-4 ad_336_280">
    {if empty($studio_sample)}{designModel.ad(336, 280)}{/if}
</div>

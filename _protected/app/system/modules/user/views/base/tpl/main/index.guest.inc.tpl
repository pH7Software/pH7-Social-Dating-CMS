<div class="right col-lg-4 col-md-4 col-sm-5 col-xs-10 animated fadeInRight">
    <h1 class="red3 italic underline">{headline}</h1>
    {if $is_admin_auth OR $is_aff_auth}
        {manual_include 'switch_account.inc.tpl'}
    {else}
        <div class="center">
            <a href="{{ $design->url('user','main','login') }}" class="btn btn-primary btn-lg">
                <strong>{% escape(UserDesignCore::loginButtonLabel(t('Sign in'))) %}</strong>
            </a>
        </div>
    {/if}
    {if !empty($studio_sample)}
        {{ $this->display('main/sample_form.inc.tpl', $sample_path) }}
    {else}
        {{ JoinForm::step1() }}
    {/if}

    <div class="counter center">
        <h2 class="red3">{if !empty($members_heading)}{members_heading}{else}{lang 'Community members'}{/if}</h2>
        {if empty($studio_sample)}{{ $userDesign->userCounter() }}{/if}
    </div>
</div>

<div class="left col-lg-7 col-md-8 col-sm-7 col-xs-12">
    <div class="folio_block animated fadeInDown">
        <h1 class="red3 italic underline">{slogan}</h1>

        {if !empty($studio_sample)}
            <div class="splash_slideshow">
                <img class="img-responsive" src="{url_tpl_img}slideshow/1.jpg" alt="" />
            </div>
        {else}
            <div class="splash_slideshow">
                <div class="window">
                    <div class="img_reel">
                        {for $i in [1,2,3,4,5]}
                            <a href="{url_root}">
                                <img src="{url_tpl_img}slideshow/{i}.jpg" alt="{lang 'Social Dating Web App'}" />
                            </a>
                        {/for}
                    </div>
                </div>
                <div class="paging">
                    <a href="#" rel="1">1</a>
                    <a href="#" rel="2">2</a>
                    <a href="#" rel="3">3</a>
                    <a href="#" rel="4">4</a>
                    <a href="#" rel="5">5</a>
                </div>
            </div>
        {/if}
    </div>

    <div class="block_txt">
        <h2>{if !empty($promo_heading)}{promo_heading}{else}{lang 'Meet people near %0% who share your interests', $design->geoIp(false)}{/if}</h2>
        {promo_text}
    </div>

    {if $is_users_block}
        <div class="carousel animated fadeInLeft">
            {{ $userDesignModel->carouselProfiles() }}
        </div>
    {/if}
</div>
{if !empty($home_design)}
    {{ DesignStudioCore::sections($home_design, $is_payment_enabled) }}
{/if}

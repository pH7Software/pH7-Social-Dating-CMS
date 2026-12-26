{{ $num_enabled_membership = 0 }}

<div class="center">
    <div class="col-md-8 col-md-offset-2">
        <div class="panel panel-default">
            <h3 class="panel-heading">
                {lang 'Choose your membership'}
            </h3>
            <div class="panel-body">
                <ul class="list-group">
                    {each $membership in $memberships}
                        {if $membership->isPurchasable}
                            {{ $num_enabled_membership++ }}
                            <li class="list-group-item clearfix">
                                <div class="pull-left">
                                    <h4 class="underline">{% escape($membership->name) %}</h4>
                                    <h5>
                                        {if !empty($studio_sample)}USD {else}{% escape($config->values['module.setting']['currency_sign']) %}{/if}{% $membership->totalPrice %}
                                        <span class="small">
                                            {if empty($studio_sample) AND $config->values['module.setting']['vat_rate'] > 0}
                                                ({lang 'including %0%% VAT', $config->values['module.setting']['vat_rate']})
                                            {/if}
                                            {% escape(PaymentDesign::membershipTerms((int)$membership->expirationDays)) %}
                                        </span>
                                    </h5>
                                    <p class="italic">{% nl2br(escape($membership->description)) %}</p>
                                </div>
                                <p class="pull-right">
                                    {if $is_user_auth}
                                        <a
                                            class="btn btn-default"
                                            href="{{ $design->url('payment', 'main', 'pay', $membership->groupId) }}"
                                        >
                                            {lang 'Choose plan'}
                                        </a>
                                    {else}
                                        <a
                                            class="btn btn-default"
                                            href="{{ $design->url('user', 'signup', 'step1') }}"
                                        >
                                            {lang 'Join Now'}
                                        </a>
                                    {/if}
                                </p>
                            </li>
                        {/if}
                    {/each}

                    {if $num_enabled_membership === 0}
                        <li class="red">
                            {lang 'There are no other memberships available for the moment.'}<br />
                            {lang 'Please come back later on 😉'}
                        </li>
                    {/if}
                </ul>
            </div>
        </div>
    </div>
</div>

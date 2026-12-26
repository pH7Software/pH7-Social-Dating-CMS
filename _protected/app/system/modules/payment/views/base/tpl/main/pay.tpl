<div class="membership-review">
    {{ $is_paypal = $payment_gateways['paypal'] }}
    {{ $is_stripe = $payment_gateways['stripe'] }}
    {{ $is_2co = $payment_gateways['2co'] }}
    {*
         Still in development. Fork the project at https://github.com/pH7Software/pH7-Social-Dating-CMS/ and contribute to it,
         then, open a pull request :-)

         {{ $is_ccbill = $config->values['module.setting']['ccbill.enabled'] }}
     *}
    {{ $is_ccbill = false }} {* Has to be removed once CCBill will be totally integrated *}


    {if !$is_paypal AND !$is_stripe AND !$is_2co AND !$is_ccbill}
        <p class="err_msg">{lang 'No Payment System Enabled!'}</p>
    {else}
        {if $is_purchasable_membership}
            {{ $oDesign = new PaymentDesign }}

            <h3>{% escape($membership->name) %}</h3>
            <p>{% escape(PaymentDesign::membershipTerms((int)$membership->expirationDays)) %}</p>
            <p class="bold membership-total">
                {lang 'Total:'}
                {% escape($config->values['module.setting']['currency_sign']) %}{% $total_price %}
                {if $config->values['module.setting']['vat_rate'] > 0}
                    <span class="small">({lang 'including %0%% VAT', $config->values['module.setting']['vat_rate']})</span>
                {/if}
            </p>

            {if !empty($checkout_dates)}
                <div class="alert alert-warning">
                    <strong>{lang 'Your current membership expires on %0%.', escape($checkout_dates['current'])}</strong>
                    {if $checkout_dates['shorter']}
                        <p>{lang 'If we confirm payment now, your new plan would end earlier on %0%.', escape($checkout_dates['proposed'])}</p>
                    {elseif !empty($checkout_dates['proposed'])}
                        <p>{lang 'If we confirm payment now, your new plan would end on %0%.', escape($checkout_dates['proposed'])}</p>
                    {else}
                        <p>{lang 'Your new plan starts when we confirm payment.'}</p>
                    {/if}
                    <p>{lang 'Unused time does not carry over.'}</p>
                    <a class="alert-link" href="{{ $design->url('payment', 'main', 'info') }}">
                        {lang 'View my current plan'}
                    </a>
                </div>
            {/if}

            {if $is_paypal}
                <div class="vs_marg">
                    {{ $oDesign->buttonPayPal($membership, $paypal_checkout_reference) }}
                </div>
            {/if}

            {if $is_stripe}
                <div class="vs_marg">
                    {{ $oDesign->buttonStripe($membership, $checkout_token) }}
                </div>
            {/if}

            {if $is_2co}
                <div class="vs_marg">
                    {{ $oDesign->button2CheckOut($membership, $checkout_token) }}
                </div>
            {/if}

            {if $is_ccbill}
                <div class="vs_marg">
                    {{ $oDesign->buttonCCBill($membership, $checkout_token) }}
                </div>
            {/if}
        {else}
            <p class="err_msg">{lang 'Membership requested is not available!'}</p>
        {/if}
    {/if}
</div>

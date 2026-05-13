{assign var="payment_url" value="payment_notification.index_redirect?payment=retailpay"|fn_url:'C':'http'}
{assign var="result_url" value="payment_notification.process?payment=retailpay"|fn_url:'C':'http'}

<p class="muted">
    {__("retailpay_setting_notice", [
        "[payment_url]" => $payment_url,
        "[result_url]" => $result_url
    ]) nofilter}
</p>

<hr />

<div class="control-group">
    <label class="control-label" for="environment">{__("retailpay_environment")}:</label>
    <div class="controls">
        <select name="payment_data[processor_params][environment]" id="environment" class="input-medium">
            <option value="staging" {if $processor_params.environment == "staging"}selected="selected"{/if}>{__("retailpay_staging")}</option>
            <option value="production" {if $processor_params.environment == "production"}selected="selected"{/if}>{__("retailpay_production")}</option>
        </select>
    </div>
</div>

{* Production Fields *}
<div class="control-group retailpay-prod-fields">
    <label class="control-label" for="merchant_id_prod">{__("retailpay_merchant_id_production")}:</label>
    <div class="controls">
        <input type="text" name="payment_data[processor_params][merchant_id_prod]"
               id="merchant_id_prod"
               value="{$processor_params.merchant_id_prod|default:''}"
               class="input-large" />
    </div>
</div>

<div class="control-group retailpay-prod-fields">
    <label class="control-label" for="api_key_prod">{__("retailpay_api_key_production")}:</label>
    <div class="controls">
        <input type="text" name="payment_data[processor_params][api_key_prod]"
               id="api_key_prod"
               value="{$processor_params.api_key_prod|default:''}"
               class="input-large" />
    </div>
</div>

<div class="control-group retailpay-prod-fields">
    <label class="control-label" for="secret_key_prod">{__("retailpay_secret_key_production")}:</label>
    <div class="controls">
        <input type="password" name="payment_data[processor_params][secret_key_prod]"
               id="secret_key_prod"
               value="{$processor_params.secret_key_prod|default:''}"
               class="input-large" />
    </div>
</div>

{* Staging Fields *}
<div class="control-group retailpay-stage-fields">
    <label class="control-label" for="merchant_id_stage">{__("retailpay_merchant_id_staging")}:</label>
    <div class="controls">
        <input type="text" name="payment_data[processor_params][merchant_id_stage]"
               id="merchant_id_stage"
               value="{$processor_params.merchant_id_stage|default:''}"
               class="input-large" />
    </div>
</div>

<div class="control-group retailpay-stage-fields">
    <label class="control-label" for="api_key_stage">{__("retailpay_api_key_staging")}:</label>
    <div class="controls">
        <input type="text" name="payment_data[processor_params][api_key_stage]"
               id="api_key_stage"
               value="{$processor_params.api_key_stage|default:''}"
               class="input-large" />
    </div>
</div>

<div class="control-group retailpay-stage-fields">
    <label class="control-label" for="secret_key_stage">{__("retailpay_secret_key_staging")}:</label>
    <div class="controls">
        <input type="password" name="payment_data[processor_params][secret_key_stage]"
               id="secret_key_stage"
               value="{$processor_params.secret_key_stage|default:''}"
               class="input-large" />
    </div>
</div>

{literal}
<script type="text/javascript">
    (function(_, $) {
        $(document).ready(function () {
            function toggleRetailpayFields() {
                var env = $('#environment').val();
                $('.retailpay-prod-fields').toggle(env === 'production');
                $('.retailpay-stage-fields').toggle(env === 'staging');
            }
            toggleRetailpayFields();
            $('#environment').on('change', toggleRetailpayFields);
        });
    })(Tygh, Tygh.$);
</script>
{/literal}

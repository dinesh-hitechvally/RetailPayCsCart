test
<div class="ty-credit-card">
    <div class="form-group">
        <label for="retailpay_card_number">{__("retailpay_card_number")}</label>
        <input type="text" id="retailpay_card_number" name="payment_info[card_number]" class="input-text" required />
    </div>

    <div class="form-group">
        <label for="retailpay_expiry">{__("retailpay_expiry")}</label>
        <input type="text" id="retailpay_expiry" name="payment_info[expiry_date]" class="input-text" placeholder="MM/YY" required />
    </div>

    <div class="form-group">
        <label for="retailpay_cvv">{__("retailpay_cvv")}</label>
        <input type="password" id="retailpay_cvv" name="payment_info[cvv]" class="input-text" required />
    </div>
</div>

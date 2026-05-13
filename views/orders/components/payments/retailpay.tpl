<div class="ty-credit-card" style="width:100%; max-width:100%; margin:10px; border: 1px solid #acbdcd;">
    <div class="litecheckout__group">
        <div class="litecheckout__item litecheckout__item--fill" style="margin-left: 0; margin-right: 0;">
            <h2 class="litecheckout__step-title">Card Information:</h2>
        </div>
    </div>
    <div class="ty-control-group">
        <label for="retailpay_card_number" class="ty-control-group__title">Card Number</label>
        <input type="text" class="litecheckout__input card-number" id="retailpay_card_number" name="card[number]" maxlength="19" placeholder="•••• •••• •••• ••••" autocomplete="cc-number" required="">
    </div>
    <div class="litecheckout__group">
        <div class="litecheckout__field" style="flex: 1; margin-right: 10px;">
            <label for="retailpay_expiry_month" class="ty-control-group__title">Expiry Date</label>
            <div class="ty-input-group">
                <input type="number" style="text-align:right;" class="litecheckout__input card-expiry-month" name="card[expirationMonth]" id="retailpay_expiry_month" placeholder="MM" min="1" max="12" maxlength="2" autocomplete="cc-exp-month" required=""><span class="seperator"></span><input type="number" class="litecheckout__input card-expiry-year" name="card[expirationYear]" id="retailpay_expiry_year" placeholder="YY" min="01" max="99" maxlength="2" autocomplete="cc-exp-year" required="">
            </div>
        </div>
        <div class="litecheckout__field" style="flex: 1; margin-left: 10px;">
            <label for="retailpay_cvv" class="ty-control-group__title">CVV</label>
            <input class="litecheckout__input card-cvv" type="password" id="retailpay_cvv" name="card[securityCode]" maxlength="4" placeholder="•••" autocomplete="cc-csc" required="">
        </div>
    </div>
</div>

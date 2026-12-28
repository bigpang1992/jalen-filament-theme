<x-m::field :label="__('front.shop.password')">
    <input type="password" name="password" required minlength="6" autocomplete="new-password" enterkeyhint="next">
</x-m::field>
<x-m::field :label="__('front.shop.password_confirm')">
    <input type="password" name="password_confirmation" required minlength="6" autocomplete="new-password" enterkeyhint="done">
</x-m::field>

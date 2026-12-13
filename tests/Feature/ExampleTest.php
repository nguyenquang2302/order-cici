<?php

test('home redirects to data normalization', function () {
    $this->get(route('home'))->assertRedirect('/dashboard');
});

<?php

test('la raíz lleva al panel', function () {
    $this->get(route('home'))->assertRedirect('/admin');
});

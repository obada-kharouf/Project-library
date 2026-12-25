<?php

return [
    'welcome' => ['title' => 'Welcome, :name', 'body' => 'Your account is verified. You can now borrow books.'],
    'new_order' => ['title' => 'New order', 'body' => 'Order :code from :name is waiting to be prepared.'],
    'ship' => ['title' => 'On its way to you', 'body' => 'Your order :code has been shipped.'],
    'recv' => ['title' => 'Order delivered', 'body' => 'Your order :code has been delivered. Enjoy reading!'],
    'pay' => ['title' => 'Payment confirmed', 'body' => 'The library confirmed the payment for your order :code.'],
    'due' => ['title' => 'Return date is near', 'body' => 'The nearest return date in your order :code is :date.'],
    'due_overdue' => ['title' => 'Return is overdue', 'body' => 'One or more books in your order :code are overdue (:date). Please return them to the library.'],
];

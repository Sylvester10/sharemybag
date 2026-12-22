<?php
defined('BASEPATH') or exit('No direct script access allowed');
require_once __DIR__ . '/Bookings_ajax.php';

class Canceled_bookings_ajax extends Bookings_ajax
{
    protected $listStatus = 'canceled';
}

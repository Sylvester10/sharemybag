<?php
defined('BASEPATH') or exit('No direct script access allowed');
require_once __DIR__ . '/Bookings_ajax.php';

class Completed_bookings_ajax extends Bookings_ajax
{
    protected $listStatus = 'completed';
}

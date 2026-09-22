<?php

namespace App;

enum AccessMode: string
{
    case AppToken = 'app_token';
    case ApiKey = 'api_key';
    case Public = 'public';
}

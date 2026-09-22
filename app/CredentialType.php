<?php

namespace App;

enum CredentialType: string
{
    case AppToken = 'app_token';
    case ApiKey = 'api_key';
}

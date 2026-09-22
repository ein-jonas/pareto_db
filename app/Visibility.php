<?php

namespace App;

enum Visibility: string
{
    case Private = 'private';
    case Shared = 'shared';
    case Public = 'public';
}

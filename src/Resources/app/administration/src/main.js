const { Locale } = Shopware;

import './service/fib-immutable-ledger.api.service';
import './module/fib-immutable-ledger';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Locale.extend('de-DE', deDE);
Locale.extend('en-GB', enGB);

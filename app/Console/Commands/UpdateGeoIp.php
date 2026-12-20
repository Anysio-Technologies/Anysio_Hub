<?php

namespace App\Console\Commands;

use App\Services\Geo\IpCountry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use MaxMind\Db\Reader;
use Throwable;

/**
 * Downloads the IP-to-country database used to work out a visitor's country (App\Services\Geo\IpCountry).
 * Runs monthly from the scheduler. The new file only replaces the old one after it opens and answers
 * a test lookup, so a bad download never breaks the site.
 */
class UpdateGeoIp extends Command
{
    protected $signature = 'hub:geoip-update';

    protected $description = 'Download the IP-to-country database (config hub.geoip)';

    public function handle(): int
    {
        $path = config('hub.geoip.database');
        $url = str_replace(['{year}', '{month}'], [now()->format('Y'), now()->format('m')], (string) config('hub.geoip.download_url'));
        if (! $path || ! str_starts_with($url, 'https://')) {
            $this->error('Set HUB_GEOIP_DATABASE and an https HUB_GEOIP_DOWNLOAD_URL first.');

            return self::FAILURE;
        }

        File::ensureDirectoryExists(dirname($path));
        $download = $path.'.download';
        $fresh = $path.'.new';

        try {
            Http::timeout(120)->retry(3, 2000)->sink($download)->get($url)->throw();

            $body = file_get_contents($download);
            $data = str_ends_with(parse_url($url, PHP_URL_PATH) ?? '', '.gz') ? gzdecode($body) : $body;
            if ($data === false || $data === '') {
                throw new \RuntimeException('The download is empty or not a valid gzip file.');
            }
            file_put_contents($fresh, $data);

            // Must open and know a well-known public address before it replaces the current file.
            $reader = new Reader($fresh);
            $check = IpCountry::countryOf($reader->get('8.8.8.8'));
            $reader->close();
            if (IpCountry::normalise($check) === null) {
                throw new \RuntimeException('The downloaded file has no country data.');
            }

            rename($fresh, $path);
        } catch (Throwable $e) {
            $this->error('IP country database not updated: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            File::delete([$download, $fresh]);
        }

        $this->info('IP country database updated: '.$path);

        return self::SUCCESS;
    }
}

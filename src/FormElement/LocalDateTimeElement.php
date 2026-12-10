<?php

namespace ipl\Html\FormElement;

use DateTime;
use DateTimeZone;
use ipl\Validator\DateTimeValidator;
use ipl\Validator\ValidatorChain;

class LocalDateTimeElement extends InputElement
{
    public const FORMAT = 'Y-m-d\TH:i:s';

    protected $type = 'datetime-local';

    protected $defaultAttributes = ['step' => '1'];

    /** @var DateTime */
    protected $value;

    public function setValue($value)
    {
        if (is_string($value)) {
            $originalVal = $value;
            $value = DateTime::createFromFormat(static::FORMAT, $value);
            // In Chrome, if the seconds are set to 00, DateTime::createFromFormat() returns false.
            // Create DateTime without seconds in format
            if ($value === false) {
                $format = substr(static::FORMAT, 0, strrpos(static::FORMAT, ':') ?: null);
                $value = DateTime::createFromFormat($format, $originalVal);
            }

            // Browsers never submit an offset, but other clients (e.g. API requests) may send one to state
            // which point in time they mean, e.g. 2021-02-10T16:00:00+01:00 or 2021-02-10T15:00:00Z
            if ($value === false) {
                $value = $this->createFromRfc3339($originalVal);
            }

            if ($value === false) {
                $value = $originalVal;
            }
        }

        return parent::setValue($value);
    }

    public function getValueAttribute()
    {
        if (! $this->value instanceof DateTime) {
            return $this->value;
        }

        return $this->value->format(static::FORMAT);
    }

    /**
     * Create a DateTime from a value with a numeric UTC offset or Z, in the default timezone
     *
     * @param string $value
     *
     * @return DateTime|false
     */
    private function createFromRfc3339(string $value): DateTime|false
    {
        $dateTime = DateTime::createFromFormat(DateTime::RFC3339, $value);

        // The parser also accepts timezone names and abbreviations, which RFC 3339 does not allow
        $expected = str_ends_with($value, 'Z') ? substr($value, 0, -1) . '+00:00' : $value;
        if ($dateTime === false || $dateTime->format(DateTime::RFC3339) !== $expected) {
            return false;
        }

        // The parser takes any two-digit offset hour, RFC 3339 only 00 to 23
        if (abs($dateTime->getOffset()) >= 24 * 3600) {
            return false;
        }

        // Keep the point in time, but present it in the timezone local values are read in
        return $dateTime->setTimezone(new DateTimeZone(date_default_timezone_get()));
    }

    protected function addDefaultValidators(ValidatorChain $chain): void
    {
        $chain->add(new DateTimeValidator());
    }
}

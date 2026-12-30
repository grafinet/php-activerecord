<?php

/**
 * @package ActiveRecord
 */

namespace ActiveRecord;

use DateMalformedStringException;
use ReturnTypeWillChange;
use Stringable;

/**
 * An extension of PHP's DateTime class to provide dirty flagging and easier formatting options.
 *
 * All date and datetime fields from your database will be created as instances of this class.
 *
 * Example of formatting and changing the default format:
 *
 * <code>
 * $now = new ActiveRecord\DateTime('2010-01-02 03:04:05');
 * ActiveRecord\DateTimeInterface::$DEFAULT_FORMAT = 'short';
 *
 * echo $now->format();         # 02 Jan 03:04
 * echo $now->format('atom');   # 2010-01-02T03:04:05-05:00
 * echo $now->format('Y-m-d');  # 2010-01-02
 *
 * # __toString() uses the default formatter
 * echo (string)$now;           # 02 Jan 03:04
 * </code>
 *
 * You can also add your own pre-defined friendly formatters:
 *
 * <code>
 * ActiveRecord\DateTimeInterface::$FORMATS['awesome_format'] = 'H:i:s m/d/Y';
 * echo $now->format('awesome_format')  # 03:04:05 01/02/2010
 * </code>
 *
 * @package ActiveRecord
 * @see http://php.net/manual/en/class.datetime.php
 */
class DateTime extends \DateTime implements DateTimeInterface, Stringable
{
    /**
     * Default format used for format() and __toString()
     */
    public static string $DEFAULT_FORMAT = 'rfc2822';

    /**
     * Pre-defined format strings.
     */
    public static array $FORMATS = [
        'db'      => 'Y-m-d H:i:s',
        'number'  => 'YmdHis',
        'time'    => 'H:i',
        'short'   => 'd M H:i',
        'long'    => 'F d, Y H:i',
        'atom'    => \DateTimeInterface::ATOM,
        'cookie'  => \DateTimeInterface::COOKIE,
        'iso8601' => \DateTimeInterface::ISO8601,
        'rfc822'  => \DateTimeInterface::RFC822,
        'rfc850'  => \DateTimeInterface::RFC850,
        'rfc1036' => \DateTimeInterface::RFC1036,
        'rfc1123' => \DateTimeInterface::RFC1123,
        'rfc2822' => \DateTimeInterface::RFC2822,
        'rfc3339' => \DateTimeInterface::RFC3339,
        'rss'     => \DateTimeInterface::RSS,
        'w3c'     => \DateTimeInterface::W3C];

    private $model;
    private $attribute_name;

    public function attribute_of($model, $attribute_name): void
    {
        $this->model = $model;
        $this->attribute_name = $attribute_name;
    }

    /**
     * Formats the DateTime to the specified format.
     *
     * <code>
     * $datetime->format();         # uses the format defined in DateTime::$DEFAULT_FORMAT
     * $datetime->format('short');  # d M H:i
     * $datetime->format('Y-m-d');  # Y-m-d
     * </code>
     *
     * @see FORMATS
     * @see get_format
     * @param string $format A format string accepted by get_format()
     * @return string formatted date and time string
     */
    public function format($format = null): string
    {
        return parent::format(self::get_format($format));
    }

    /**
     * Returns the format string.
     *
     * If $format is a pre-defined format in $FORMATS it will return that otherwise
     * it will assume $format is a format string itself.
     *
     * @see FORMATS
     * @param string $format A pre-defined string format or a raw format string
     * @return string|null a format string
     */
    public static function get_format($format = null): string|null
    {
        // use default format if no format specified
        if (!$format) {
            $format = self::$DEFAULT_FORMAT;
        }

        // format is a friendly
        if (array_key_exists($format, self::$FORMATS)) {
            return self::$FORMATS[$format];
        }

        // raw format
        return $format;
    }

    /**
     * This needs to be overriden so it returns an instance of this class instead of PHP's \DateTime.
     * See http://php.net/manual/en/datetime.createfromformat.php
     * @throws DateMalformedStringException
     */
    public static function createFromFormat($format, $datetime, $timezone = null): \DateTime|false
    {
        $phpDate = $timezone ? parent::createFromFormat($format, $datetime, $timezone) : parent::createFromFormat($format, $datetime);
        if (!$phpDate) {
            return false;
        }

        // convert to this class using the timestamp
        $ourDate = new static('', $phpDate->getTimezone());
        $ourDate->setTimestamp($phpDate->getTimestamp());
        return $ourDate;
    }

    public function __toString(): string
    {
        return $this->format();
    }

    /**
     * Handle PHP object `clone`.
     *
     * This makes sure that the object doesn't still flag an attached model as
     * dirty after cloning the DateTime object and making modifications to it.
     *
     * @return void
     */
    public function __clone()
    {
        $this->model = null;
        $this->attribute_name = null;
    }

    private function flag_dirty(): void
    {
        if ($this->model) {
            $this->model->flag_dirty($this->attribute_name);
        }
    }

    public function setDate(int $year, int $month, int $day): \DateTime
    {
        $this->flag_dirty();
        return parent::setDate($year, $month, $day);
    }

    public function setISODate($year, $week, $dayOfWeek = 1): \DateTime
    {
        $this->flag_dirty();
        return parent::setISODate($year, $week, $dayOfWeek);
    }

    public function setTime($hour, $minute, $second = 0, $microsecond = 0): \DateTime
    {
        $this->flag_dirty();
        return parent::setTime($hour, $minute, $second, $microsecond);
    }

    public function setTimestamp($timestamp): \DateTime
    {
        $this->flag_dirty();
        return parent::setTimestamp($timestamp);
    }

    public function setTimezone($timezone): \DateTime
    {
        $this->flag_dirty();
        return parent::setTimezone($timezone);
    }

    #[ReturnTypeWillChange]
    public function modify($modifier): \DateTime
    {
        $this->flag_dirty();
        return parent::modify($modifier);
    }

    public function add($interval): \DateTime
    {
        $this->flag_dirty();
        return parent::add($interval);
    }

    public function sub($interval): \DateTime
    {
        $this->flag_dirty();
        return parent::sub($interval);
    }

}

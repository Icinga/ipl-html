<?php

namespace ipl\Tests\Html;

use DateTime;
use ipl\Html\FormElement\LocalDateTimeElement;
use ipl\Html\Test\TestCase;
use ipl\I18n\NoopTranslator;
use ipl\I18n\StaticTranslator;

class LocalDateTimeElementTest extends TestCase
{
    public function testRendersValueAttributeAsString()
    {
        $element = new LocalDateTimeElement('test');
        $element->setValue(DateTime::createFromFormat(LocalDateTimeElement::FORMAT, '2021-02-10T16:00:00'));

        $this->assertHtml(
            '<input type="datetime-local" step="1" name="test" value="2021-02-10T16:00:00">',
            $element
        );
    }

    public function testReturnsADatTimeObjectOnGetValue()
    {
        $element = new LocalDateTimeElement('test');
        $element->setValue('2021-02-10T16:00:00');

        $this->assertInstanceOf('DateTime', $element->getValue());
    }

    /**
     * @depends testReturnsADatTimeObjectOnGetValue
     */
    public function testValueAttributeHoldsAStringValue()
    {
        $this->markTestSkipped('Requires https://github.com/Icinga/ipl-html/pull/3');

        $element = new LocalDateTimeElement('test');
        $element->setValue('2021-02-10T16:00:00');

        $this->assertEquals('2021-02-10T16:00:00', $element->getAttributes()->get('value')->getValue());
    }

    public function testAcceptsAValueWithAnOffset()
    {
        $this->withTimezone('Africa/Johannesburg', function () {
            $element = new LocalDateTimeElement('test');
            $element->setValue('2021-02-10T16:00:00+01:00');

            $this->assertInstanceOf('DateTime', $element->getValue());
            $this->assertSame(1612969200, $element->getValue()->getTimestamp());
            $this->assertSame('Africa/Johannesburg', $element->getValue()->getTimezone()->getName());
            $this->assertHtml(
                '<input type="datetime-local" step="1" name="test" value="2021-02-10T17:00:00">',
                $element
            );
        });
    }

    public function testAcceptsAValueInUtcWithZ()
    {
        $this->withTimezone('Africa/Johannesburg', function () {
            $element = new LocalDateTimeElement('test');
            $element->setValue('2021-02-10T15:00:00Z');

            $this->assertSame(1612969200, $element->getValue()->getTimestamp());
        });
    }

    public function testReadsAValueWithoutAnOffsetInTheDefaultTimezone()
    {
        $this->withTimezone('Africa/Johannesburg', function () {
            $element = new LocalDateTimeElement('test');
            $element->setValue('2021-02-10T17:00:00');

            $this->assertSame(1612969200, $element->getValue()->getTimestamp());
        });
    }

    public function testKeepsThePointInTimeInATimezoneWithDst()
    {
        $this->withTimezone('Europe/Berlin', function () {
            $element = new LocalDateTimeElement('test');
            $element->setValue('2021-07-10T16:00:00+00:00');

            $this->assertSame(1625932800, $element->getValue()->getTimestamp());
            $this->assertSame('2021-07-10T18:00:00', $element->getValueAttribute());

            // 02:30 occurs twice on this day, the offset tells which one is meant
            $element->setValue('2021-10-31T02:30:00+02:00');
            $this->assertSame(1635640200, $element->getValue()->getTimestamp());

            $element->setValue('2021-10-31T02:30:00+01:00');
            $this->assertSame(1635643800, $element->getValue()->getTimestamp());
        });
    }

    public function testConvertsANegativeOffsetAcrossMidnight()
    {
        $this->withTimezone('Africa/Johannesburg', function () {
            $element = new LocalDateTimeElement('test');
            $element->setValue('2021-02-10T22:00:00-05:00');

            $this->assertSame('2021-02-11T05:00:00', $element->getValueAttribute());
        });
    }

    public function testAValueWithAnOffsetIsValid()
    {
        $element = new LocalDateTimeElement('test');
        $element->setValue('2021-02-10T16:00:00+01:00');

        $this->assertTrue($element->isValid());
    }

    public function testRejectsAnOffsetThatIsNotInRfc3339Format()
    {
        StaticTranslator::$instance = new NoopTranslator();

        $values = [
            '2021-02-10T16:00+01:00', // no seconds
            '2021-02-10T16:00:00.000+01:00', // fractional seconds
            '2021-02-10T16:00:00+0100',
            '2021-02-10T16:00:00 CET',
            '2021-02-10T16:00:00EST',
            '2021-02-10T16:00:00Europe/Berlin',
            '2021-02-30T16:00:00+01:00',
            '2021-02-10T16:00:00+24:00', // offset hour beyond 23
            '2021-02-10T16:00:00-00:00',
            '2021-02-10T16:00:00z',
            '2021-02-10T16:00:00+01:00:30',
            '2021-02-10T16:00:00 +01:00',
            '2016-12-31T23:59:60Z', // leap second
            '2021-02-10T24:00:00Z'
        ];

        foreach ($values as $value) {
            $element = new LocalDateTimeElement('test');
            $element->setValue($value);

            $this->assertSame($value, $element->getValue(), $value);
            $this->assertFalse($element->isValid(), $value);
        }
    }

    public function testKeepsAnUnparsableValueAsString()
    {
        StaticTranslator::$instance = new NoopTranslator();

        $element = new LocalDateTimeElement('test');
        $element->setValue('2021-02-10 17:00 tomorrow');

        $this->assertSame('2021-02-10 17:00 tomorrow', $element->getValue());
        $this->assertFalse($element->isValid());
    }

    private function withTimezone(string $timezone, callable $test): void
    {
        $previous = date_default_timezone_get();
        date_default_timezone_set($timezone);
        try {
            $test();
        } finally {
            date_default_timezone_set($previous);
        }
    }
}

<?php
class Localization
{
    public $name;

    public function __construct($nameAr, $nameEn)
    {
        $this->name = [
            'AR' => $nameAr,
            'EN' => $nameEn
        ];
    }

    public function toArray()
    {
        return $this->name;
    }
}
?>
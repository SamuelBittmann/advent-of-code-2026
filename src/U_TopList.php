<?php declare(strict_types=1);

final class U_TopList
{
    private $capacity;
    private array $elements = [];
    private array $values = [];

    public array $top_elements {
        get {
            return [...$this->elements];
        }
    }

    public function __construct(int $capacity) {
        $this->capacity = $capacity;
    }

    public function add($element, int $elementValue) {
        if (count($this->elements) < $this->capacity) {
            $this->elements[] = $element;
            $this->values[] = $elementValue;
        } else {
            $lowestValueIndex = 0;
            $lowestSeenValue = null;

            for ($i = 0; $i < count($this->values); $i++) {
                if (is_null($lowestSeenValue) || $this->values[$i] < $lowestSeenValue) {
                    $lowestValueIndex = $i;
                    $lowestSeenValue = $this->values[$i];
                }
            }

            if ($elementValue > $lowestSeenValue) {
                $this->elements[$lowestValueIndex] = $element;
                $this->values[$lowestValueIndex] = $elementValue;
            }
        }
    }
}
<?php
declare(strict_types=1);

namespace App\Models;

use App\Support\Action;
use Illuminate\Database\Eloquent\Model;

final class Target extends Model
{
    protected $table = 'targets';
    public $timestamps = false;
    protected $guarded = [];

    /** @return array{type:string,label:string,data:array<string,string>} the button of this target */
    public function action(): array
    {
        $type = (string) $this->action_type;
        $data = json_decode((string) $this->action_data, true);
        return ['type' => $type, 'label' => (string) $this->action_label, 'data' => is_array($data) ? $data : []];
    }

    public function hasAction(): bool
    {
        return $this->action()['type'] !== Action::NONE;
    }
}

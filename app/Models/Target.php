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
        $data = $this->action_data === null ? null : json_decode((string) $this->action_data, true);
        if (!is_array($data)) {
            // A row saved before the button became a template: its WhatsApp values are still in the old columns.
            $data = $type === 'whatsapp' ? ['phone' => (string) $this->phone, 'text' => (string) $this->order_text] : [];
        }
        return ['type' => $type, 'label' => (string) $this->action_label, 'data' => $data];
    }

    public function hasAction(): bool
    {
        return $this->action()['type'] !== Action::NONE;
    }
}

<?php

declare(strict_types=1);

namespace Simplify\Core\Models;

use App\Models\Server;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * How a server looks on the overview and its own page: a colour and a banner image, chosen by its owner.
 *
 * @property int $server_id
 * @property ?string $color
 * @property ?string $banner path on the local disk, or one of Simplify's scenes (Looks::SCENE)
 * @property ?int $banner_x where the banner sits in the card, 0-100 (null: in the middle)
 * @property ?int $banner_y
 * @property ?int $banner_zoom 100-300 per cent (null: 100)
 * @property ?string $logo an uploaded logo picture, path on the local disk
 */
final class ServerLook extends Model
{
    protected $table = 'simplify_server_looks';

    protected $fillable = ['server_id', 'color', 'banner', 'banner_x', 'banner_y', 'banner_zoom', 'logo'];

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }
}

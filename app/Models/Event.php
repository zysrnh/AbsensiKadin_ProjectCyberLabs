<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'title',
        'organizer',
        'date',
        'time',
        'venue_name',
        'venue_address',
        'maps_url',
        'maps_iframe',
        'dresscode',
        'description',
        'flyer',
        'flyer_fit',
        'event_deck_path',
        'id_card_settings',
        'display_welcome_text',
        'display_event_title',
        'display_instruction_text',
        'registration_deadline_enabled',
        'registration_deadline',
        'registration_deadline_text',
        'registration_quota',
        'is_active',
    ];

    protected $casts = [
        'registration_deadline_enabled' => 'boolean',
        'registration_quota' => 'integer',
        'is_active' => 'boolean',
        'id_card_settings' => 'array',
    ];

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    public function invitationGuests(): HasMany
    {
        return $this->hasMany(InvitationGuest::class);
    }

    /**
     * Generate slug unik dari judul event.
     */
    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'event';
        $slug = $base;
        $counter = 2;

        while (static::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Ambil event yang sedang dipilih di admin panel (atau null jika mode 'all').
     */
    public static function currentAdminEvent(): ?self
    {
        $activeId = session('active_event_id');

        if ($activeId === 'all') {
            return null;
        }

        if ($activeId) {
            $found = static::find($activeId);
            if ($found) {
                return $found;
            }
        }

        $default = static::where('is_active', true)->orderBy('id')->first() ?? static::orderBy('id')->first();
        if ($default) {
            session(['active_event_id' => $default->id]);
        }

        return $default;
    }

    /**
     * Cek apakah sesi admin saat ini sedang memantau semua event sekaligus.
     */
    public static function isAllEventsMode(): bool
    {
        return session('active_event_id') === 'all';
    }

    /**
     * Ambil event default untuk halaman publik jika tidak menyertakan slug.
     */
    public static function defaultPublicEvent(): ?self
    {
        return static::where('is_active', true)->orderByDesc('id')->first() ?? static::orderBy('id')->first();
    }

    /**
     * Cek apakah kuota atau batas waktu pendaftaran event ini sudah tercapai.
     */
    public function isRegistrationClosed(): bool
    {
        if (!$this->is_active) {
            return true;
        }

        if ($this->registration_deadline_enabled && !empty($this->registration_deadline)) {
            try {
                if (now()->greaterThan(\Carbon\Carbon::parse($this->registration_deadline))) {
                    return true;
                }
            } catch (\Throwable $e) {
                // Abaikan format tanggal yang tidak valid
            }
        }

        if ($this->registration_quota && $this->registration_quota > 0) {
            $registeredCount = $this->participants()->where('status', '!=', 'cancelled')->count();
            if ($registeredCount >= $this->registration_quota) {
                return true;
            }
        }

        return false;
    }
}

<?php

namespace App\Models;

use App\Support\BrusselsResidence;
use App\Support\Skills;
use App\Support\Themes;
use App\Support\VolunteerRoles;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

#[Fillable(['audience', 'edition_year', 'contact_name', 'email', 'answers', 'status', 'internal_notes', 'refined_brief', 'skills_needed', 'main_skills', 'backup_skills', 'themes', 'roles', 'assigned_roles', 'submission_key'])]
class Application extends Model
{
    protected $attributes = ['status' => 'applied'];

    protected static function booted(): void
    {
        // Derived, never typed: recomputed whenever a Maker's answers are saved.
        static::saving(function (Application $application) {
            if ($application->audience === 'makers' && ($application->isDirty('answers') || ! $application->exists || $application->lives_in_brussels === null)) {
                $application->lives_in_brussels = BrusselsResidence::derive($application->answers['postal_code'] ?? null, $application->answers['municipality'] ?? null);
            }
        });
        static::creating(function (Application $application) {
            if (! array_key_exists('themes', $application->getAttributes())) {
                $application->themes = Themes::normalise($application->answers['themes'] ?? []);
            }
            if (! array_key_exists('roles', $application->getAttributes())) {
                $application->roles = $application->audience === 'volunteers' ? VolunteerRoles::normalise($application->answers['roles'] ?? []) : [];
            }
            foreach (['skills_needed', 'main_skills', 'backup_skills'] as $field) {
                if (! array_key_exists($field, $application->getAttributes())) {
                    $application->{$field} = $application->audience === 'makers' && $field !== 'skills_needed'
                        ? Skills::normalise($application->answers[$field] ?? null)
                        : [];
                }
            }
        });
        static::updating(function (Application $application) {
            if (! $application->isDirty(['status', 'audience', 'edition_year'])) {
                return;
            }
            if ($application->teams()->exists() || Team::where('organisation_application_id', $application->id)->exists()) {
                if (! in_array($application->status, ['selected', 'confirmed'], true)
                    || $application->isDirty(['audience', 'edition_year'])) {
                    throw ValidationException::withMessages(['status' => 'Remove this application from its team before changing its eligibility or edition.']);
                }
            }
        });
    }

    /** Deletes the application with its reviews. Locks the row first, like Matchmaking, so a team cannot claim it meanwhile. */
    public function deleteUnlessInTeam(): bool
    {
        return DB::transaction(function (): bool {
            $fresh = static::query()->whereKey($this->id)->lockForUpdate()->first();
            if (! $fresh) {
                return true;
            }
            if ($fresh->teams()->exists() || $fresh->organisationTeam()->exists()) {
                return false;
            }

            return (bool) $fresh->delete();
        }, 3);
    }

    protected function casts(): array
    {
        return ['answers' => 'array', 'edition_year' => 'integer', 'skills_needed' => 'array', 'main_skills' => 'array', 'backup_skills' => 'array', 'themes' => 'array', 'roles' => 'array', 'assigned_roles' => 'array', 'receipt_sent_at' => 'datetime'];
    }

    protected function displayName(): Attribute
    {
        return Attribute::get(fn () => $this->answers['organisation_name'] ?? $this->contact_name);
    }

    /** Languages the organisation works in, as the lowercase keys the Maker language filter uses. */
    protected function organisationLanguageKeys(): Attribute
    {
        return Attribute::get(fn () => array_values(array_intersect(
            ['english', 'dutch', 'french'],
            array_map('strtolower', array_filter((array) ($this->answers['organisation_languages'] ?? []), 'is_string')),
        )));
    }

    protected function averageRating(): Attribute
    {
        return Attribute::get(fn () => $this->reviews()->avg('rating'));
    }

    /** Maker applications from the same email address, for the volunteer "Also applied as Maker" hint. */
    public function makerApplicationsWithSameEmail(): Collection
    {
        return static::query()->where('audience', 'makers')->whereRaw('lower(email) = ?', [mb_strtolower($this->email)])
            ->orderByDesc('edition_year')->get(['id', 'edition_year', 'status']);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ApplicationReview::class);
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'application_team')->withTimestamps();
    }

    public function organisationTeam(): HasOne
    {
        return $this->hasOne(Team::class, 'organisation_application_id');
    }
}

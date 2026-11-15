<?php
namespace App\Services\StructuredData;
use App\Models\Organization;
interface StructuredDataProvider {
 public function supports(Organization $organization): bool;
 public function respondsTo(string $query): bool;
 public function answer(Organization $organization, string $query): ?string;
}

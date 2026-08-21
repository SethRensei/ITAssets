<?php

namespace App\Enum;

enum UserRole: string
{
	case EMPLOYEE = 'ROLE_EMPLOYEE';
	case OPERATOR = 'ROLE_OPERATOR';
	case SERVICE_MANAGER = 'ROLE_SERVICE_MANAGER';
	case ASSET_MANAGER = 'ROLE_ASSET_MANAGER';
	case IT_ADMIN = 'ROLE_IT_ADMIN';

	public function label(): string
	{
		return match ($this) {
			self::EMPLOYEE => '👤 Employé',
			self::OPERATOR => ' 🛠️ Opérateur',
			self::SERVICE_MANAGER => '👔 Responsable Service',
			self::ASSET_MANAGER => '📦 Asset Manager',
			self::IT_ADMIN => '⚙️ Administrateur IT',
		};
	}

	public function badgeColor(): string
	{
		return match ($this) {
			self::EMPLOYEE => 'primary-300',
			self::OPERATOR => 'success-700',
			self::SERVICE_MANAGER => 'success-100',
			self::ASSET_MANAGER => 'warning',
			self::IT_ADMIN => 'destructive-200',
		};
	}
}

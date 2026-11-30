<?php
declare(strict_types=1);

/**
 * This file is part of the Happyr Doctrine Specification package.
 *
 * (c) Tobias Nyholm <tobias@happyr.com>
 *     Kacper Gunia <kacper@gunia.me>
 *     Peter Gribanov <info@peter-gribanov.ru>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace tests\Happyr\DoctrineSpecification\Operand;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;
use Doctrine\DBAL\Types\TypeRegistry;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Happyr\DoctrineSpecification\Operand\Operand;
use Happyr\DoctrineSpecification\Operand\Value;
use PhpSpec\ObjectBehavior;
use tests\Happyr\DoctrineSpecification\Player;

/**
 * @mixin Value
 */
final class ValueSpec extends ObjectBehavior
{
    private $value = 'foo';

    private $valueType;

    public function let(): void
    {
        $this->beConstructedWith($this->value, $this->valueType);
    }

    public function it_is_a_value(): void
    {
        $this->shouldBeAnInstanceOf(Value::class);
    }

    public function it_is_a_operand(): void
    {
        $this->shouldBeAnInstanceOf(Operand::class);
    }

    public function it_is_transformable(QueryBuilder $qb, ArrayCollection $parameters): void
    {
        $context = 'a';

        $qb->getParameters()->willReturn($parameters);
        $parameters->count()->willReturn(10);

        $qb->setParameter('comparison_10', $this->value, $this->valueType)->willReturn($qb)->shouldBeCalled();

        $this->transform($qb, $context)->shouldReturn(':comparison_10');
    }

    public function it_is_transformable_dbal_type(QueryBuilder $qb, ArrayCollection $parameters): void
    {
        $valueType = 'date';
        $this->beConstructedWith($this->value, $valueType);

        $qb->getParameters()->willReturn($parameters);
        $parameters->count()->willReturn(10);

        $qb->setParameter('comparison_10', $this->value, $valueType)->willReturn($qb)->shouldBeCalled();

        $this->transform($qb, 'a')->shouldReturn(':comparison_10');
    }

    public function it_is_transformable_pdo_type(QueryBuilder $qb, ArrayCollection $parameters): void
    {
        $valueType = \PDO::PARAM_INT;
        $this->beConstructedWith($this->value, $valueType);

        $qb->getParameters()->willReturn($parameters);
        $parameters->count()->willReturn(10);

        $qb->setParameter('comparison_10', $this->value, $valueType)->willReturn($qb)->shouldBeCalled();

        $this->transform($qb, 'a')->shouldReturn(':comparison_10');
    }

    public function it_converts_an_object_with_the_type_of_the_connection(
        QueryBuilder $qb,
        ArrayCollection $parameters,
        EntityManagerInterface $em,
        Connection $connection,
        AbstractPlatform $platform,
    ): void {
        $player = new Player('Moe', 'M', 1230);
        $this->beConstructedWith($player);

        $configuration = new Configuration();
        $configuration->setTypeProvider(new TypeRegistry([
            'Player' => new class extends Type {
                public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
                {
                    return 'VARCHAR(255)';
                }

                public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): mixed
                {
                    return $value->pseudo;
                }
            },
        ]));
        $qb->getEntityManager()->willReturn($em);
        $em->getConnection()->willReturn($connection);
        $connection->getConfiguration()->willReturn($configuration);
        $connection->getDatabasePlatform()->willReturn($platform);
        $qb->getParameters()->willReturn($parameters);
        $parameters->count()->willReturn(10);

        $qb->setParameter('comparison_10', 'Moe', null)->willReturn($qb)->shouldBeCalled();

        $this->transform($qb, 'a')->shouldReturn(':comparison_10');
    }

    public function it_is_executable(): void
    {
        $candidate = null; // not used

        $this->execute($candidate)->shouldReturn($this->value);
    }
}

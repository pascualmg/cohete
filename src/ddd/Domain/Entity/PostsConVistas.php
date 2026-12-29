<?php

namespace pascualmg\cohete\ddd\Domain\Entity;

use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\PostId;
use React\Promise\PromiseInterface;

/** Las únicas puertas al texto de un post con las vistas contadas. */
interface PostsConVistas
{
    /** El post entero sin gastar nada: solo para su autor, con la clave ya comprobada. Post o null. */
    public function abrir(PostId $postId): PromiseInterface;

    /** Gasta una vista y entrega el post entero. Null si no queda ninguna: de dos a la vez, una se lo lleva. */
    public function gastarVista(PostId $postId): PromiseInterface;

    /** Vuelve a cero el contador: republicar un post agotado lo revive, como con la autodestrucción. */
    public function reponerVistas(PostId $postId): PromiseInterface;
}

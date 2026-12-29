<?php

namespace pascualmg\cohete\ddd\Domain\Entity;

use React\Promise\PromiseInterface;

/** Los posts que dejan palabras o continúan a otro. Sin cuerpo: solo lo que hace falta para enlazarlos. */
interface PostsDeCadena
{
    public function findDeCadena(): PromiseInterface; //of an array of posts
}
